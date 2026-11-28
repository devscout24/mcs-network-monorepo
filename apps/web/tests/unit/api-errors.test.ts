import { describe, it, expect, mock } from "bun:test";
import { ApiError, applyServerErrors } from "@/lib/api/errors";

describe("ApiError class", () => {
  it("initializes with status code and error details", () => {
    const error = new ApiError("Validation failed", 422, {
      email: ["The email field is required."],
    });

    expect(error.status).toBe(422);
    expect(error.message).toBe("Validation failed");
    expect(error.isValidationError).toBe(true);
    expect(error.errors?.email).toEqual(["The email field is required."]);
  });

  it("creates ApiError from Laravel 422 response payload", () => {
    const rawPayload = {
      message: "The given data was invalid.",
      errors: {
        postcode: ["The postcode must be a valid UK postcode."],
      },
    };

    const error = ApiError.fromResponse(422, rawPayload);
    expect(error.status).toBe(422);
    expect(error.message).toBe("The given data was invalid.");
    expect(error.isValidationError).toBe(true);
    expect(error.errors?.postcode?.[0]).toContain("UK postcode");
  });

  it("handles HTML error pages cleanly without dumping DOM into message", () => {
    const htmlPayload = "<!DOCTYPE html><html><body>500 Internal Server Error</body></html>";
    const error = ApiError.fromResponse(500, htmlPayload);

    expect(error.status).toBe(500);
    expect(error.message).toBe("Server error (500)");
  });
});

describe("applyServerErrors helper", () => {
  it("maps Laravel 422 validation errors to react-hook-form setError callback", () => {
    const mockSetError = mock(() => {});

    const apiError = new ApiError("Unprocessable Entity", 422, {
      postcode: ["Invalid postcode format."],
      vehicleType: ["Vehicle type is required."],
    });

    const applied = applyServerErrors(
      apiError,
      mockSetError as unknown as Parameters<typeof applyServerErrors>[1]
    );

    expect(applied).toBe(true);
    expect(mockSetError).toHaveBeenCalledTimes(2);
    expect(mockSetError).toHaveBeenCalledWith("postcode", {
      type: "server",
      message: "Invalid postcode format.",
    });
    expect(mockSetError).toHaveBeenCalledWith("vehicleType", {
      type: "server",
      message: "Vehicle type is required.",
    });
  });

  it("returns false and does not call setError if error is not a 422 validation error", () => {
    const mockSetError = mock(() => {});
    const serverError = new ApiError("Internal error", 500);

    const applied = applyServerErrors(
      serverError,
      mockSetError as unknown as Parameters<typeof applyServerErrors>[1]
    );

    expect(applied).toBe(false);
    expect(mockSetError).toHaveBeenCalledTimes(0);
  });
});
