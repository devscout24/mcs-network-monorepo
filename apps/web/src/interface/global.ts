import type { FooterColumn, FooterContactInfo, FooterLink, FooterSocialLinks } from "./footer";

export interface GlobalHeaderData {
  logo_url?: string;
  alt_text?: string;
}

export interface GlobalFooterData {
  footer_logo?: string;
  short_description?: string;
  description?: string;
  services?: FooterLink[];
  servicesLinks?: FooterColumn;
  quickLinks?: FooterColumn;
  contact?: FooterContactInfo;
  contactInfo?: FooterContactInfo;
  copyright_text?: string;
  copyright?: string;
  dynamic_pages?: Array<FooterLink & { id?: number; title?: string; slug?: string }>;
  legalLinks?: Array<FooterLink & { id?: number; title?: string; slug?: string }>;
  socialLinks?: FooterSocialLinks;
}

export interface GlobalContentData {
  header?: GlobalHeaderData;
  footer?: GlobalFooterData;
}
