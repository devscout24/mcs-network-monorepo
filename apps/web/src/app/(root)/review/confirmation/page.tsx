import type { Metadata } from "next";
import { ConfirmationPage } from "@/components/common/confirmation-page";
import { REVIEW_CONFIRMATION } from "@/constants/review";

export const metadata: Metadata = {
  title: "Review Submitted | MCS Network",
  description: "Thank you for submitting your customer review with MCS Network.",
};

/**
 * Confirmation page displayed after successful review submission.
 */
export default function ReviewConfirmationPage() {
  return (
    <ConfirmationPage
      title={REVIEW_CONFIRMATION.title}
      description={REVIEW_CONFIRMATION.description}
      note={REVIEW_CONFIRMATION.note}
      buttonText={REVIEW_CONFIRMATION.buttonText}
      buttonHref={REVIEW_CONFIRMATION.buttonHref}
    />
  );
}
