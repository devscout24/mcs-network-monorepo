"use client";

import { useState } from "react";
import { ErrorView } from "@/components/common/error-view";

/**
 * Preview page for testing and inspecting the Error screen state.
 */
export default function ErrorPreviewPage() {
  const [resetCount, setResetCount] = useState(0);

  const handleReset = () => {
    setResetCount((prev) => prev + 1);
  };

  const sampleError = {
    name: "ApplicationError",
    message: "Failed to establish connection with leisure engineer booking service.",
    digest: `ERR_MCS_${1000 + resetCount}`,
  };

  return (
    <main className="flex min-h-[70vh] flex-col justify-center">
      <ErrorView
        error={sampleError}
        reset={handleReset}
      />
    </main>
  );
}
