/**
 * @file Engineer Portal interfaces for MCS Network.
 */

/** Left-side information panel configuration for engineer screens. */
export interface EngineerPanelConfig {
  tag: string;
  title: string;
  description: string;
  checklist: readonly string[];
}

/** Form card header and footer configuration. */
export interface EngineerFormHeaderConfig {
  tag: string;
  title: string;
  description: string;
}

/** Form input field definition. */
export interface EngineerFormField {
  name: string;
  label: string;
  placeholder: string;
  type: string;
  required: boolean;
  maxLength?: number;
}

/** Engineer Application form configuration. */
export interface EngineerApplicationFormConfig {
  tag: string;
  title: string;
  description: string;
  fields: readonly EngineerFormField[];
  submitButtonText: string;
}

/** Engineer Application Confirmation screen configuration. */
export interface ApplicationConfirmationConfig {
  title: string;
  description: string;
  note: string;
  buttonText?: string;
  buttonHref?: string;
}

/** Engineer Login form configuration. */
export interface EngineerLoginFormConfig {
  tag: string;
  title: string;
  description: string;
  emailPlaceholder: string;
  passwordPlaceholder: string;
  forgotPasswordLabel: string;
  forgotPasswordHref: string;
  submitButtonText: string;
  helpText: string;
}

/** First-time Set Password form configuration. */
export interface SetPasswordFormConfig {
  tag: string;
  title: string;
  description: string;
  defaultEmail?: string;
  passwordPlaceholder: string;
  confirmPasswordPlaceholder: string;
  submitButtonText: string;
  agreementNote: string;
}

/** Payload submitted by an applicant on the engineer application form. */
export interface EngineerApplicationSubmissionPayload {
  fullName: string;
  email: string;
  phone: string;
  location: string;
  experience_years?: number;
  qualifications?: string[];
  cover_note?: string;
}

/** Full CMS bundle for the Engineer Application page. */
export interface EngineerApplicationPageData {
  panel: EngineerPanelConfig;
  form: EngineerApplicationFormConfig;
  meta: {
    title: string;
    description: string;
  };
}

/** Authenticated user with associated engineer profile payload from Laravel Sanctum. */
export interface EngineerAuthUser {
  id: number;
  name: string;
  email: string;
  phone?: string | null;
  role: string;
  avatar?: string | null;
  is_active?: boolean;
  engineer?: {
    id: number;
    user_id?: number;
    slug?: string;
    bio?: string | null;
    service_area?: string | null;
    service_radius_miles?: number;
    postcode?: string | null;
    qualifications?: string[] | null;
    is_available: boolean;
    acceptance_rate?: number;
    on_time_rate?: number;
    average_rating?: number;
    jobs_completed?: number;
    status?: string;
    balance?: number;
  } | null;
}

/** Successful response payload returned from engineer login or set-password endpoints. */
export interface EngineerAuthResponseData {
  token: string;
  token_type: string;
  user: EngineerAuthUser;
}

export interface SetPasswordPayload {
  token: string;
  password: string;
  password_confirmation: string;
}

export interface LoginPayload {
  email: string;
  password: string;
}

