import { describe, it, expect } from "bun:test";
import { coalesce, pickFirst } from "@/lib/utils/coalesce";

describe("coalesce utility", () => {
  it("returns the first defined, non-null, non-empty candidate", () => {
    expect(coalesce(undefined, null, "", "hello", "world")).toBe("hello");
  });

  it("returns the fallback value when all previous candidates are empty or null", () => {
    expect(coalesce(undefined, null, "", "default")).toBe("default");
  });

  it("preserves false and 0 as valid values", () => {
    expect(coalesce(undefined, false, true)).toBe(false);
    expect(coalesce(undefined, 0, 100)).toBe(0);
  });
});

describe("pickFirst utility", () => {
  it("picks the first matching key from a record", () => {
    const data = {
      highlight_text: "Special Offer",
      tagline: "Quality first",
    };

    expect(pickFirst(data, ["highlightText", "highlight_text"], "Fallback")).toBe("Special Offer");
    expect(pickFirst(data, ["tagline", "tag"], "Fallback")).toBe("Quality first");
  });

  it("returns the fallback when none of the keys exist or have values", () => {
    const data = { other: "value" };
    expect(pickFirst(data, ["missingKey", "alsoMissing"], "Fallback")).toBe("Fallback");
  });

  it("handles null or undefined records gracefully", () => {
    expect(pickFirst(null, ["key"], "Fallback")).toBe("Fallback");
    expect(pickFirst(undefined, ["key"], "Fallback")).toBe("Fallback");
  });
});
