import { redirect } from "next/navigation";

export interface BookRedirectPageProps {
  searchParams?: Promise<Record<string, string | string[] | undefined>>;
}

export default async function BookRedirectPage({ searchParams }: BookRedirectPageProps) {
  const resolvedParams = searchParams ? await searchParams : {};
  const query = new URLSearchParams();

  Object.entries(resolvedParams).forEach(([key, value]) => {
    if (Array.isArray(value)) {
      value.forEach((v) => query.append(key, v));
    } else if (typeof value === "string") {
      query.set(key, value);
    }
  });

  const queryString = query.toString();
  redirect(`/booking${queryString ? `?${queryString}` : ""}`);
}
