/**
 * @file src/lib/utils/coalesce.ts
 * @description Helper functions for safe fallback extraction and field coalescing.
 * Simplifies repetitive `raw.fieldA || raw.field_a || FALLBACK.fieldA` patterns across API services.
 */

/**
 * Returns the first candidate value that is strictly defined, non-null, and non-empty (if string).
 * If all candidates are null/undefined/empty, returns the final fallback value.
 */
export function coalesce<T>(...candidates: (T | null | undefined | "")[]): T {
  for (let i = 0; i < candidates.length - 1; i++) {
    const val = candidates[i];
    if (val !== undefined && val !== null && val !== "") {
      return val as T;
    }
  }
  return candidates[candidates.length - 1] as T;
}

/**
 * Safely extracts a property from an object using a list of potential property keys (e.g. camelCase and snake_case),
 * falling back to the default value if none are present.
 */
export function pickFirst<TRecord extends Record<string, unknown>, TValue>(
  record: TRecord | null | undefined,
  keys: (keyof TRecord | string)[],
  fallback: TValue
): TValue {
  if (!record || typeof record !== "object") {
    return fallback;
  }

  for (const key of keys) {
    const val = (record as Record<string, unknown>)[key as string];
    if (val !== undefined && val !== null && val !== "") {
      return val as unknown as TValue;
    }
  }

  return fallback;
}
