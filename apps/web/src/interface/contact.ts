/**
 * @file Contact interfaces for MCS Network.
 * Defines domain schemas and CMS data contracts for the Contact page (Figma node 502:6512).
 */

/** Header content contract for the contact page intro. */
export interface ContactHeaderContent {
  /** Eyebrow tag above headline (e.g. "GET IN TOUCH"). */
  tag: string;
  /** Primary page title (e.g. "Contact MCS Network"). */
  title: string;
  /** Explanatory subtitle paragraph. */
  description: string;
}

/** Interface for contact form field definitions. */
export interface ContactFormField {
  /** Input field key name. */
  name: string;
  /** Visual field label. */
  label: string;
  /** Placeholder hint text. */
  placeholder: string;
  /** Input element type. */
  type: "text" | "email" | "tel" | "textarea";
  /** Whether the field is mandatory for submission. */
  required: boolean;
}

/** Complete configuration contract for the contact form. */
export interface ContactFormConfig {
  /** Card heading (e.g. "Send Us a Message"). */
  title: string;
  /** Form input fields array. */
  fields: readonly ContactFormField[];
  /** Primary submit button label. */
  submitButtonText: string;
  /** User feedback message on successful submission. */
  successMessage: string;
}

/** Interface for an item within the dark contact info panel. */
export interface ContactPanelItem {
  /** Unique identifier. */
  id: string;
  /** Uppercase field label (e.g. "PHONE", "EMAIL", "COVERAGE", "HOURS"). */
  label: string;
  /** Display value string (e.g. "0330 127 6009"). */
  value: string;
  /** Optional interactive hyperlink (e.g. "tel:03301276009"). */
  href?: string;
  /** Dynamic SVG asset URL for CMS upload compatibility (per SKILL.md rule 5). */
  iconSrc: string;
  /** Descriptive alt text for accessibility. */
  iconAlt?: string;
  /** Fallback icon identifier. */
  iconName?: "phone" | "mail" | "map-pin" | "clock";
}

/** Aggregated CMS contract for the entire Contact page. */
export interface ContactPageData {
  /** Metadata for document title & description. */
  meta?: {
    title?: string;
    description?: string;
  };
  /** Header banner copy. */
  header: ContactHeaderContent;
  /** Contact panel info rows. */
  panelItems: readonly ContactPanelItem[];
  /** Map placeholder label or map embed configuration. */
  mapLabel: string;
  /** Optional form display config (title, submit label, success message). */
  form?: Partial<ContactFormConfig>;
}

/** Contact Inquiry API payload sent to POST /api/contact. */
export interface ContactSubmissionPayload {
  name: string;
  email: string;
  phone?: string;
  subject?: string;
  message: string;
}

/** Contact Submission result payload inside ApiResponse.data */
export interface ContactSubmissionData {
  id: number;
  name: string;
  email: string;
  created_at: string;
}

/** Contact page data bundle inside ApiResponse.data from GET /api/content/pages/contact. */
export interface ContactPageBundle {
  page?: {
    name?: string;
    meta_title?: string;
    meta_description?: string;
  };
  sections?: {
    hero?: {
      subtitle?: string;
      tag?: string;
      tagline?: string;
      title?: string;
      description?: string;
    };
    contact_details?: {
      title?: string;
      description?: string;
      items?: ContactPanelItem[];
      panelItems?: ContactPanelItem[];
    };
  };
}
