import type { Metadata } from "next";
import { NavBar } from "@/components/common/nav-bar";
import { Footer } from "@/components/common/footer";
import { NotFoundView } from "@/components/common/not-found-view";

export const metadata: Metadata = {
  title: "Page Not Found (404) | MCS Network",
  description:
    "The page you are looking for does not exist or has been moved. Find mobile motorhome and caravan engineers across the UK.",
};

/**
 * Top-level global 404 Not Found page for unmatched routes.
 */
export default function GlobalNotFound() {
  return (
    <>
      <NavBar />
      <main className="flex-1 flex flex-col">
        <NotFoundView />
      </main>
      <Footer />
    </>
  );
}
