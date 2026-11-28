/**
 * @file src/app/(root)/book/[engineer]/page.tsx
 * @description Direct QR & booking link route for engineers (e.g. /book/tom-mitchell) forwarding to booking flow with assigned engineer preselected.
 */

import { redirect } from "next/navigation";

export interface BookEngineerPageProps {
  params: Promise<{ engineer: string }>;
  searchParams?: Promise<Record<string, string | string[] | undefined>>;
}

export default async function BookEngineerPage({
  params,
  searchParams,
}: BookEngineerPageProps) {
  const { engineer } = await params;
  const resolvedParams = searchParams ? await searchParams : {};
  const query = new URLSearchParams();

  query.set("qr", engineer);

  Object.entries(resolvedParams).forEach(([key, value]) => {
    if (key !== "qr") {
      if (Array.isArray(value)) {
        value.forEach((v) => query.append(key, v));
      } else if (typeof value === "string") {
        query.set(key, value);
      }
    }
  });

  redirect(`/booking?${query.toString()}`);
}
