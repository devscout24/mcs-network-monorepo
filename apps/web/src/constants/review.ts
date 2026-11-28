/**
 * @file Review page constants for MCS Network.
 * Covers copy for customer feedback submission, ratings, and confirmation.
 */

/** Left-side information panel for the review page. */
export const REVIEW_PAGE_PANEL = {
  tag: "SHARE YOUR FEEDBACK",
  title: "How did we do?",
  description:
    "Your review helps other motorhome and caravan owners find engineers they can trust — and helps us recognise great work across the network.",
  checklist: [
    "Takes less than a minute",
    "No account or sign-in needed",
    "Shared with your engineer and our team",
  ],
} as const;

/** Review form card copy and job details. */
export const REVIEW_FORM_CONFIG = {
  jobTitle: "Habitation Checks with Certified Engineer",
  jobDetails: "Completed Thu 21 Aug 2026 • 12 Willow Grove, Leeds",
  ratingLabel: "Rate your experience",
  feedbackLabel: "Tell us more (optional)",
  feedbackPlaceholder: "What went well? Anything we could improve?",
  submitButtonText: "Submit Review",
} as const;

/** Review submitted confirmation copy. */
export const REVIEW_CONFIRMATION = {
  title: "Thanks for your review!",
  description:
    "Your feedback helps us recognise great work and maintain high standards across the MCS Network.",
  note: "Your rating and comments have been recorded and shared with your engineer.",
  buttonText: "Return to Home",
  buttonHref: "/",
} as const;
