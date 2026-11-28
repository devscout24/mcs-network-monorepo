import { redirect } from "next/navigation";

/**
 * Convenience redirect route from /terms to /terms-and-services.
 */
export default function TermsRedirectPage() {
  redirect("/terms-and-services");
}
