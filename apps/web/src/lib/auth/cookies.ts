/**
 * @file src/lib/auth/cookies.ts
 * @description Client-side cookie management utilities for authentication tokens.
 */

export const ENGINEER_TOKEN_COOKIE = "engineer_token";
const DEFAULT_MAX_AGE = 60 * 60 * 24 * 30; // 30 days in seconds

export interface CookieOptions {
  path?: string;
  maxAge?: number;
  domain?: string;
  sameSite?: "Strict" | "Lax" | "None";
  secure?: boolean;
}

/**
 * Retrieves a cookie value by name in browser environments.
 */
export function getCookie(name: string): string | null {
  if (typeof document === "undefined") {
    return null;
  }

  const nameEQ = `${encodeURIComponent(name)}=`;
  const ca = document.cookie.split(";");

  for (let i = 0; i < ca.length; i++) {
    let c = ca[i];
    while (c.charAt(0) === " ") c = c.substring(1, c.length);
    if (c.indexOf(nameEQ) === 0) {
      return decodeURIComponent(c.substring(nameEQ.length, c.length));
    }
  }

  return null;
}

/**
 * Sets a cookie with standard secure defaults in browser environments.
 */
export function setCookie(
  name: string,
  value: string,
  options: CookieOptions = {}
): void {
  if (typeof document === "undefined") {
    return;
  }

  const {
    path = "/",
    maxAge = DEFAULT_MAX_AGE,
    domain,
    sameSite = "Lax",
    secure = typeof window !== "undefined" && window.location.protocol === "https:",
  } = options;

  let cookieString = `${encodeURIComponent(name)}=${encodeURIComponent(value)}`;

  if (maxAge !== undefined) {
    cookieString += `; max-age=${maxAge}`;
  }

  if (path) {
    cookieString += `; path=${path}`;
  }

  if (domain) {
    cookieString += `; domain=${domain}`;
  }

  if (sameSite) {
    cookieString += `; samesite=${sameSite}`;
  }

  if (secure) {
    cookieString += "; secure";
  }

  document.cookie = cookieString;
}

/**
 * Deletes a cookie by name by expiring it immediately.
 */
export function removeCookie(name: string, path = "/"): void {
  if (typeof document === "undefined") {
    return;
  }

  document.cookie = `${encodeURIComponent(name)}=; path=${path}; max-age=0; expires=Thu, 01 Jan 1970 00:00:00 GMT`;
}

/**
 * Gets the current engineer Sanctum Bearer token from cookies.
 */
export function getEngineerToken(): string | null {
  return getCookie(ENGINEER_TOKEN_COOKIE);
}

/**
 * Stores the engineer Sanctum Bearer token in secure cookies.
 * NOTE: httpOnly cannot be set via client-side JavaScript (document.cookie).
 * The Sanctum token is returned in the JSON login payload and attached to API requests via JS.
 * In production or over HTTPS, the cookie is strictly locked with `secure: true` and `sameSite: Lax`.
 */
export function setEngineerToken(token: string): void {
  const isHttps = typeof window !== "undefined" && window.location.protocol === "https:";
  const isLocalhost =
    typeof window !== "undefined" &&
    (window.location.hostname === "localhost" || window.location.hostname === "127.0.0.1");
  const isProduction = process.env.NODE_ENV === "production" && !isLocalhost;

  setCookie(ENGINEER_TOKEN_COOKIE, token, {
    path: "/",
    maxAge: DEFAULT_MAX_AGE,
    sameSite: "Lax",
    secure: isHttps || isProduction,
  });
}

/**
 * Clears the engineer Sanctum Bearer token cookie.
 */
export function removeEngineerToken(): void {
  removeCookie(ENGINEER_TOKEN_COOKIE, "/");
}
