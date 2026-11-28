/**
 * Normalizes asset URLs from backend:
 * - Converts http://localhost:8000/images/... -> /images/... (served from frontend public/images)
 * - Converts http://localhost:8000/storage/... -> /storage/... (proxied to backend storage via Next rewrites)
 * - Converts http://localhost:8000/assets/... -> /assets/...
 */
export function normalizeImageUrl(url?: string, fallback: string = ""): string {
  if (!url) return fallback;
  const trimmed = url.trim();

  // If path is a relative storage subfolder, prefix with /storage/
  if (
    trimmed.startsWith("job-media/") ||
    trimmed.startsWith("job-photos/") ||
    trimmed.startsWith("inspection-item-photos/") ||
    trimmed.startsWith("avatars/")
  ) {
    return `/storage/${trimmed}`;
  }

  const normalized = trimmed
    .replace(
      /^https?:\/\/(localhost|127\.0\.0\.1)(:\d+)?\/images\//i,
      "/images/"
    )
    .replace(
      /^https?:\/\/(localhost|127\.0\.0\.1)(:\d+)?\/storage\//i,
      "/storage/"
    )
    .replace(
      /^https?:\/\/(localhost|127\.0\.0\.1)(:\d+)?\/assets\//i,
      "/assets/"
    );
  return normalized || fallback;
}
