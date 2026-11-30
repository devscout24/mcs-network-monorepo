/**
 * @file Footer interfaces for MCS Network.
 */

/** Interface for a standard footer link. */
export interface FooterLink {
  /** The text displayed for the link. */
  label: string;
  /** The destination URL or anchor. */
  href: string;
}

/** Interface for a column of links in the footer. */
export interface FooterColumn {
  /** Column heading. */
  title: string;
  /** Array of links within the column. */
  links: readonly FooterLink[];
}

/** Interface for footer contact details. */
export interface FooterContactInfo {
  /** Section heading. */
  title: string;
  /** Telephone contact number. */
  phone: string;
  /** Primary contact email address. */
  email: string;
  /** Service coverage area description. */
  coverage: string;
  /** Physical office/business address lines or formatted address string. */
  address?: readonly string[] | string;
}

/** Social media profile links displayed in the footer. */
export interface FooterSocialLinks {
  facebook?: string;
  instagram?: string;
}
