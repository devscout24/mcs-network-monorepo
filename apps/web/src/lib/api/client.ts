import { ApiError } from "./errors";
import type { ApiResponse, RequestOptions } from "./types";
import { getEngineerToken } from "@/lib/auth/cookies";

const DEFAULT_TIMEOUT = 30000; // 30 seconds

export async function apiClient<T>(
  endpoint: string,
  options: RequestOptions = {}
): Promise<ApiResponse<T>> {
  const {
    method = "GET",
    body,
    headers = {},
    token,
    revalidate,
    tags,
    cache,
    timeout = DEFAULT_TIMEOUT,
    signal: externalSignal,
  } = options;

  const baseUrl =
    typeof window === "undefined"
      ? process.env.API_INTERNAL_URL ||
        process.env.NEXT_PUBLIC_API_URL ||
        "http://127.0.0.1:8000/api"
      : process.env.NEXT_PUBLIC_API_URL || "http://127.0.0.1:8000/api";

  const cleanEndpoint = endpoint.startsWith("/") ? endpoint.slice(1) : endpoint;
  const url = `${baseUrl.replace(/\/+$/, "")}/${cleanEndpoint}`;

  const isFormData =
    typeof FormData !== "undefined" && body instanceof FormData;

  const authToken =
    token || (typeof window !== "undefined" ? getEngineerToken() : null);

  const requestHeaders: Record<string, string> = {
    Accept: "application/json",
    ...(!isFormData && { "Content-Type": "application/json" }),
    ...(authToken ? { Authorization: `Bearer ${authToken}` } : {}),
    ...(headers as Record<string, string>),
  };

  const controller = new AbortController();
  const timeoutId = setTimeout(() => controller.abort(), timeout);
  const signal = externalSignal || controller.signal;

  const fetchOptions: RequestInit & {
    next?: { revalidate?: number | false; tags?: string[] };
  } = {
    method,
    headers: requestHeaders,
    body: body
      ? isFormData
        ? body
        : typeof body === "string"
        ? body
        : JSON.stringify(body)
      : undefined,
    signal,
    cache: cache ?? (revalidate !== undefined || tags ? undefined : "no-store"),
    ...(revalidate !== undefined || tags
      ? {
          next: {
            ...(revalidate !== undefined && { revalidate }),
            ...(tags && { tags }),
          },
        }
      : {}),
  };

  try {
    const response = await fetch(url, fetchOptions);
    clearTimeout(timeoutId);

    const contentType = response.headers.get("content-type");
    const isJson = contentType?.includes("application/json");
    const rawData = isJson ? await response.json() : await response.text();

    if (!response.ok) {
      throw ApiError.fromResponse(response.status, rawData);
    }

    return rawData as ApiResponse<T>;
  } catch (err) {
    clearTimeout(timeoutId);
    if (err instanceof ApiError) throw err;

    if (err instanceof Error && err.name === "AbortError") {
      throw new ApiError(`Request timeout after ${timeout}ms: ${url}`, 408);
    }

    throw new ApiError(
      `Network failure requesting ${url}: ${
        err instanceof Error ? err.message : String(err)
      }`,
      0,
      undefined,
      err
    );
  }
}
