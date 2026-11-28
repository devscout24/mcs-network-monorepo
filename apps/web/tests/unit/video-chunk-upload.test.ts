/**
 * @file tests/unit/video-chunk-upload.test.ts
 * @description Unit tests for inspectionService.uploadMedia covering direct upload,
 * 5 MB chunked video upload, 2 GB max-size guard, 120s timeout, and automatic retry on 429/5xx.
 */

import { describe, it, expect, mock, beforeEach } from "bun:test";

interface MockCall {
  endpoint: string;
  options: Record<string, unknown>;
}

const apiCalls: MockCall[] = [];
let mockApiImpl: (endpoint: string, options?: Record<string, unknown>) => Promise<unknown> = async () => ({
  success: true,
  data: { id: 1, media_type: "photo", url: "/storage/job-media/test.jpg" },
});

mock.module("@/lib/api/client", () => ({
  apiClient: async (endpoint: string, options: Record<string, unknown> = {}) => {
    apiCalls.push({ endpoint, options });
    return mockApiImpl(endpoint, options);
  },
}));

import { inspectionService } from "@/lib/api/services/inspection.service";

function createFakeFile(name: string, sizeBytes: number, type: string): File {
  const file = new File(["x"], name, { type });
  Object.defineProperty(file, "size", { value: sizeBytes });
  file.slice = ((start?: number, end?: number) => {
    const s = start ?? 0;
    const e = end ?? sizeBytes;
    const b = new Blob(["chunk-bytes"], { type });
    Object.defineProperty(b, "size", { value: Math.max(0, e - s) });
    return b;
  }) as typeof file.slice;
  return file;
}

describe("inspectionService.uploadMedia (Video Chunking & Retry Guard)", () => {
  beforeEach(() => {
    apiCalls.length = 0;
  });

  it("uploads small files (<= 5 MB) in a single POST with 120s timeout", async () => {
    mockApiImpl = async () => ({
      success: true,
      data: { id: 42, media_type: "photo", url: "/storage/job-media/photo.jpg", caption: "Roof" },
    });

    const smallFile = createFakeFile("roof.jpg", 2 * 1024 * 1024, "image/jpeg");
    const result = await inspectionService.uploadMedia(77, smallFile, "Roof");

    expect(result.id).toBe(42);
    expect(result.media_type).toBe("photo");
    expect(apiCalls.length).toBe(1);
    expect(apiCalls[0]?.endpoint).toBe("/engineer/jobs/77/inspection/media");
    expect(apiCalls[0]?.options.timeout).toBe(120000);
  });

  it("splits large videos (> 5 MB) into 5 MB chunks sent sequentially to /media/chunk", async () => {
    let seenChunks = 0;
    mockApiImpl = async (_endpoint, options) => {
      const fd = options?.body as FormData;
      const idx = Number(fd.get("chunk_index"));
      const total = Number(fd.get("total_chunks"));
      seenChunks++;

      if (idx + 1 < total) {
        return { success: true, data: { completed: false, chunk_index: idx } };
      }
      return {
        success: true,
        data: {
          completed: true,
          id: 99,
          media_type: "video",
          url: "/storage/job-media/walkthrough.mp4",
          caption: "Full inspection video",
        },
      };
    };

    // 12 MB video -> ceil(12 / 5) = 3 chunks
    const videoFile = createFakeFile("walkthrough.mp4", 12 * 1024 * 1024, "video/mp4");
    const result = await inspectionService.uploadMedia(15, videoFile, "Full inspection video");

    expect(seenChunks).toBe(3);
    expect(apiCalls.length).toBe(3);
    expect(apiCalls.every((c) => c.endpoint === "/engineer/jobs/15/inspection/media/chunk")).toBe(true);
    expect(apiCalls.every((c) => c.options.timeout === 120000)).toBe(true);
    expect(result).toEqual({
      id: 99,
      media_type: "video",
      url: "/storage/job-media/walkthrough.mp4",
      caption: "Full inspection video",
    });

    // All chunks share the exact same upload_id
    const uploadIds = apiCalls.map((c) => (c.options.body as FormData).get("upload_id"));
    expect(new Set(uploadIds).size).toBe(1);
  });

  it("retries a chunk automatically on 429 Too Many Requests and succeeds", async () => {
    const origSetTimeout = globalThis.setTimeout;
    // Fast-forward backoff timers in unit tests
    (globalThis as unknown as { setTimeout: typeof setTimeout }).setTimeout = ((
      fn: (...args: unknown[]) => void
    ) => origSetTimeout(fn, 0)) as typeof setTimeout;

    let chunk0Attempts = 0;
    mockApiImpl = async (_endpoint, options) => {
      const fd = options?.body as FormData;
      const idx = Number(fd.get("chunk_index"));
      const total = Number(fd.get("total_chunks"));

      if (idx === 0 && chunk0Attempts === 0) {
        chunk0Attempts++;
        const err = new Error("Too Many Attempts") as Error & { status?: number };
        err.status = 429;
        throw err;
      }

      if (idx + 1 < total) {
        return { success: true, data: { completed: false, chunk_index: idx } };
      }
      return {
        success: true,
        data: { completed: true, id: 105, media_type: "video", url: "/storage/job-media/retried.mp4" },
      };
    };

    try {
      const videoFile = createFakeFile("retried.mp4", 7 * 1024 * 1024, "video/mp4"); // 2 chunks
      const result = await inspectionService.uploadMedia(22, videoFile);

      expect(result.id).toBe(105);
      expect(chunk0Attempts).toBe(1);
      // 2 attempts on chunk 0 + 1 attempt on chunk 1 = 3 calls
      expect(apiCalls.length).toBe(3);
    } finally {
      (globalThis as unknown as { setTimeout: typeof setTimeout }).setTimeout = origSetTimeout;
    }
  });

  it("rejects files larger than 2 GB before making any network request", async () => {
    const oversized = createFakeFile("huge.mp4", 2 * 1024 * 1024 * 1024 + 1, "video/mp4");

    let caughtMessage = "";
    try {
      await inspectionService.uploadMedia(10, oversized);
    } catch (err) {
      caughtMessage = err instanceof Error ? err.message : String(err);
    }

    expect(caughtMessage).toContain("larger than 2 GB");
    expect(apiCalls.length).toBe(0);
  });
});
