/**
 * @file Navigation interfaces for MCS Network.
 */

/** Interface representing a navigation link item. */
export interface NavLink {
  /** The visible label for the link. */
  label: string;
  /** The route destination href. */
  href: string;
}

/** Interface representing a navigation action button. */
export interface NavAction {
  /** The visible button text. */
  label: string;
  /** The route destination href. */
  href: string;
  /** Visual presentation style. */
  variant: "primary" | "outline";
}
