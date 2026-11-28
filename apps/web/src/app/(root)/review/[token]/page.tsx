import type { Metadata } from "next";
import ReviewPage from "../page";

interface ReviewTokenPageProps {
  params: Promise<{
    token: string;
  }>;
}

export const metadata: Metadata = {
  title: "Leave a Verified Customer Review | MCS Network",
  description:
    "Share your verified feedback for your recent motorhome or caravan service completed by an MCS Network engineer.",
};

/**
 * Direct token URL route: /review/[token]
 * Seamlessly resolves the token parameter and delegates to ReviewPage.
 */
export default async function ReviewTokenPage({ params }: ReviewTokenPageProps) {
  const { token } = await params;
  return <ReviewPage searchParams={Promise.resolve({ token })} />;
}
