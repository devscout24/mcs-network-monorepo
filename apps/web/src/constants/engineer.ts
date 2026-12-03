/**
 * @file Engineer Portal constants for MCS Network.
 * Covers copy for Engineer Application, Confirmation, Login, and First-time Password setup.
 */

import type {
  EngineerPanelConfig,
  EngineerFormHeaderConfig,
  EngineerFormField,
  EngineerApplicationFormConfig,
  ApplicationConfirmationConfig,
  EngineerLoginFormConfig,
  SetPasswordFormConfig,
} from "@/interface/engineer";

export type {
  EngineerPanelConfig,
  EngineerFormHeaderConfig,
  EngineerFormField,
  EngineerApplicationFormConfig,
  ApplicationConfirmationConfig,
  EngineerLoginFormConfig,
  SetPasswordFormConfig,
};

/** Engineer Application page copy. */
export const ENGINEER_APPLICATION_PANEL: EngineerPanelConfig = {
  tag: "JOIN OUR NETWORK",
  title: "Become a Certified MCS Network Engineer",
  description:
    "We're always looking for qualified, insured engineers to join our growing network — launching across Scotland and expanding UK-wide. Tell us a bit about yourself below and our team will be in touch to talk through the next steps.",
  checklist: [
    "Flexible, self-employed working — you choose your own diary",
    "Work from wherever you're based — no fixed office required",
    "One shared service catalogue — every engineer works the same jobs",
    "A simple first step — send your details and we'll take it from there",
  ],
} as const;

export const ENGINEER_APPLICATION_FORM: EngineerApplicationFormConfig = {
  tag: "ENGINEER APPLICATION",
  title: "Apply to Join MCS Network",
  description:
    "Share your details below and our team will be in touch to talk through the next steps — this isn't an account signup, just a way to get in touch.",
  fields: [
    { name: "fullName", label: "Full name", placeholder: "e.g. John Doe", type: "text", required: true },
    { name: "email", label: "Email address", placeholder: "e.g. engineer@example.com", type: "email", required: true },
    { name: "phone", label: "Phone number", placeholder: "e.g. 07890 123456", type: "tel", required: true },
    { name: "location", label: "Postcode / Location", placeholder: "e.g. LS1 2AB", type: "text", required: true, maxLength: 10 },
  ] as const,
  submitButtonText: "Submit Application",
} as const;

/** Engineer Application Confirmation screen copy. */
export const APPLICATION_CONFIRMATION: ApplicationConfirmationConfig = {
  title: "Application Received",
  description:
    "Thanks for getting in touch. Your details have been sent to our team, and we'll reach out to discuss next steps.",
  note: "No account has been created — this is just a first step. Our team will contact you directly to talk you through what happens next.",
  buttonText: "Return to Home",
  buttonHref: "/",
} as const;

/** Engineer Login screen copy. */
export const ENGINEER_LOGIN_PANEL: EngineerPanelConfig = {
  tag: "ENGINEER PORTAL",
  title: "Everything you need for the day ahead",
  description:
    "Log in to your engineer account to see your assigned jobs, manage your diary, and track your earnings.",
  checklist: [
    "Your daily diary and assigned jobs, in one place",
    "Digital job checklists and photo uploads on-site",
    "Earnings overview and payout requests",
  ],
} as const;

export const ENGINEER_LOGIN_FORM: EngineerLoginFormConfig = {
  tag: "ENGINEER ACCESS",
  title: "Engineer Login",
  description: "Log in to view your jobs, diary, and earnings.",
  emailPlaceholder: "e.g. engineer@example.com",
  passwordPlaceholder: "Enter your password",
  forgotPasswordLabel: "Forgot password?",
  forgotPasswordHref: "/forgot-password",
  submitButtonText: "Log In",
  helpText: "Don't have login details? Contact MCS Network to get set up as an engineer.",
} as const;

/** Set Password screen copy. */
export const SET_PASSWORD_PANEL: EngineerPanelConfig = {
  tag: "GET STARTED",
  title: "Welcome — let's set your password",
  description:
    "Your MCS Network engineer account has been created. Set your own password to finish setting up and get straight to your jobs, diary, and earnings.",
  checklist: [
    "Your daily diary and assigned jobs, in one place",
    "Digital job checklists and photo uploads on-site",
    "Earnings overview and payout requests",
  ],
} as const;

export const SET_PASSWORD_FORM: SetPasswordFormConfig = {
  tag: "FIRST-TIME SETUP",
  title: "Set Your Password",
  description: "This link is unique to your account and can only be used once.",
  passwordPlaceholder: "Minimum 8 characters",
  confirmPasswordPlaceholder: "Re-enter your new password",
  submitButtonText: "Set Password & Continue",
  agreementNote:
    "By continuing you agree to MCS Network's Terms & Services and Privacy Policy.",
} as const;
