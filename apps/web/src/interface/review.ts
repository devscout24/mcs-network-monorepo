/**
 * @file Review page interfaces for MCS Network.
 */

/** Left-side information panel configuration for the review page. */
export interface ReviewPagePanelConfig {
  tag: string;
  title: string;
  description: string;
  checklist: readonly string[];
}

/** Review form card copy and job details. */
export interface ReviewFormConfig {
  jobTitle: string;
  jobDetails: string;
  ratingLabel: string;
  feedbackLabel: string;
  feedbackPlaceholder: string;
  submitButtonText: string;
}

/** Review submitted confirmation copy. */
export interface ReviewConfirmationConfig {
  title: string;
  description: string;
  note: string;
  buttonText: string;
  buttonHref: string;
}

/** Verified customer review item returned by public API. */
export interface VerifiedCustomerReview {
  id: number;
  customer_name: string;
  customer_location: string;
  service_name: string;
  vehicle?: string | null;
  overall_rating: number;
  punctuality_rating?: number | null;
  quality_rating?: number | null;
  communication_rating?: number | null;
  comment?: string | null;
  engineer?: {
    id?: number;
    name: string;
    avatar?: string | null;
    service_area?: string | null;
  };
  published_at?: string;
  date_formatted?: string;
}

/** Review aggregation statistics. */
export interface ReviewStats {
  average_rating: number;
  total_reviews: number;
  breakdown: Record<string, number>;
}

/** Public customer reviews API response envelope. */
export interface PublicReviewsResponse {
  data: VerifiedCustomerReview[];
  stats: ReviewStats;
  meta?: {
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
  };
}

/** Verified review token data returned from GET /api/reviews/verify/{token}. */
export interface ReviewVerificationData {
  id: number;
  token: string;
  engineer: {
    name: string;
    avatar?: string | null;
    service_area?: string | null;
  };
  booking: {
    reference: string;
    completed_date: string;
    service_name: string;
    vehicle: string;
  };
}

/** Payload for submitting a verified customer review. */
export interface SubmitReviewPayload {
  token: string;
  overall_rating: number;
  punctuality_rating?: number;
  quality_rating?: number;
  communication_rating?: number;
  comment?: string;
}

