import type { Metadata } from "next";
import { NotFoundView } from "@/components/common/not-found-view";

export const metadata: Metadata = {
  title: "Page Not Found (404) | MCS Network",
  description:
    "The page you are looking for does not exist or has been moved. Find mobile motorhome and caravan engineers across the UK.",
};

/**
 * 404 Not Found screen for the public-facing route group.
 * Renders inside the (root) layout with standard header navigation and footer.
 */
export default function NotFound() {
  return <NotFoundView />;
}
