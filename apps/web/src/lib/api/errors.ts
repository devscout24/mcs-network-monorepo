import type { UseFormSetError, FieldValues, Path } from "react-hook-form";

export interface LaravelValidationErrorPayload {
  message?: string;
  errors?: Record<string, string[]>;
}

export class ApiError extends Error {
  public status: number;
  public errors?: Record<string, string[]>;
  public data?: unknown;

  constructor(
    message: string,
    status: number,
    errors?: Record<string, string[]>,
    data?: unknown
  ) {
    super(message);
    this.name = "ApiError";
    this.status = status;
    this.errors = errors;
    this.data = data;
  }

  static fromResponse(status: number, data: unknown): ApiError {
    let message = `Request failed with status ${status}`;
    let errors: Record<string, string[]> | undefined = undefined;

    if (typeof data === "object" && data !== null) {
      const payload = data as LaravelValidationErrorPayload;
      if (payload.message) message = payload.message;
      if (payload.errors) errors = payload.errors;
    } else if (typeof data === "string" && data.length) {
      message =
        data.startsWith("<!DOCTYPE") || data.startsWith("<html")
          ? `Server error (${status})`
          : data;
    }

    return new ApiError(message, status, errors, data);
  }

  get isValidationError(): boolean {
    return this.status === 422 && Boolean(this.errors);
  }
}

/**
 * Maps Laravel 422 validation errors directly into react-hook-form fields.
 * Returns true if errors were found and applied.
 */
export function applyServerErrors<T extends FieldValues>(
  error: unknown,
  setError: UseFormSetError<T>
): boolean {
  if (error instanceof ApiError && error.isValidationError && error.errors) {
    for (const [field, messages] of Object.entries(error.errors)) {
      if (messages && messages.length > 0) {
        setError(field as Path<T>, {
          type: "server",
          message: messages[0],
        });
      }
    }
    return true;
  }
  return false;
}
