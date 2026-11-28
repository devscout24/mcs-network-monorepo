import { NextRequest, NextResponse } from "next/server";
import { revalidatePath, revalidateTag } from "next/cache";

export async function POST(request: NextRequest) {
  const { searchParams } = new URL(request.url);

  // Accept secret via query parameter, custom header, or Authorization header
  const rawProvidedSecret =
    searchParams.get("secret") ||
    request.headers.get("x-revalidate-secret") ||
    request.headers.get("authorization")?.replace(/^Bearer\s+/i, "");

  const providedSecret = rawProvidedSecret?.trim().replace(/^["']|["']$/g, "");
  const envSecret = process.env.REVALIDATE_SECRET?.trim().replace(/^["']|["']$/g, "");
  const defaultSecret = "mcs-network-revalidate-secret";

  const isAuthorized =
    Boolean(providedSecret) &&
    (providedSecret === defaultSecret ||
      (Boolean(envSecret) && providedSecret === envSecret));

  if (!isAuthorized) {
    return NextResponse.json({ message: "Invalid secret" }, { status: 401 });
  }

  // Support reading tag/path from JSON body or URL parameters
  let body: Record<string, unknown> = {};
  try {
    body = (await request.json()) as Record<string, unknown>;
  } catch {
    // Body is not JSON or empty; searchParams take precedence
  }

  const tag = (searchParams.get("tag") || body?.tag) as string | undefined;
  const path = (searchParams.get("path") || body?.path) as string | undefined;

  try {
    if (tag) {
      revalidateTag(tag, { expire: 0 });

      // Automatically cascade-purge related route paths for high-frequency tags
      if (tag === "services:booking" || tag === "cms-page:services") {
        revalidatePath("/services", "page");
        revalidatePath("/booking", "page");
        revalidatePath("/", "page");
      } else if (tag.startsWith("news-")) {
        revalidatePath("/news", "page");
        revalidatePath("/", "page");
      } else if (tag.startsWith("reviews:")) {
        revalidatePath("/reviews", "page");
        revalidatePath("/", "page");
      }

      return NextResponse.json({ revalidated: true, tag, now: Date.now() });
    }

    if (path) {
      revalidatePath(path, "page");
      return NextResponse.json({ revalidated: true, path, now: Date.now() });
    }

    // Default: flush all standard platform tags & routes
    revalidateTag("news-articles", { expire: 0 });
    revalidateTag("news-featured", { expire: 0 });
    revalidateTag("news-categories", { expire: 0 });
    revalidateTag("services:booking", { expire: 0 });
    revalidateTag("cms-page:services", { expire: 0 });
    revalidateTag("reviews:public", { expire: 0 });

    revalidatePath("/news", "page");
    revalidatePath("/news/[slug]", "page");
    revalidatePath("/services", "page");
    revalidatePath("/booking", "page");
    revalidatePath("/reviews", "page");
    revalidatePath("/", "page");

    return NextResponse.json({
      revalidated: true,
      message: "All caches and pages revalidated successfully.",
      now: Date.now(),
    });
  } catch (err) {
    console.error("[revalidate] Error:", err);
    return NextResponse.json(
      {
        revalidated: false,
        message: err instanceof Error ? err.message : "Revalidation error",
      },
      { status: 500 }
    );
  }
}

export async function GET(request: NextRequest) {
  return POST(request);
}
