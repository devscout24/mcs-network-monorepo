import { redirect } from "next/navigation";

/**
 * Convenience redirect route from /privacy to /privacy-policy.
 */
export default function PrivacyRedirectPage() {
  redirect("/privacy-policy");
}
