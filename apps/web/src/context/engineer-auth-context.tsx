/**
 * @file src/context/engineer-auth-context.tsx
 * @description Context and Provider for certified engineer authentication state, profile caching, and session lifecycle.
 */

"use client";

import React, {
  createContext,
  useContext,
  useEffect,
  useState,
  useCallback,
  useMemo,
} from "react";
import { useRouter } from "next/navigation";
import { engineerAuthService } from "@/lib/api/services/engineer-auth.service";
import { getEngineerToken } from "@/lib/auth/cookies";
import { logger } from "@/lib/logger";
import type {
  EngineerAuthUser,
  LoginPayload,
  SetPasswordPayload,
} from "@/interface/engineer";
import type { EngineerProfile } from "@/interface/dashboard";

/**
 * Calculates display initials from an engineer's full name.
 */
function getInitials(name?: string): string {
  if (!name) return "EN";
  const parts = name.trim().split(/\s+/);
  if (parts.length === 1) return parts[0].slice(0, 2).toUpperCase();
  return (parts[0][0] + parts[parts.length - 1][0]).toUpperCase();
}

/**
 * Transforms backend user payload into dashboard EngineerProfile interface.
 */
export function mapUserToEngineerProfile(user: EngineerAuthUser): EngineerProfile {
  return {
    name: user.name,
    initials: getInitials(user.name),
    email: user.email,
    phone: user.phone || "",
    serviceArea: user.engineer?.service_area || "UK Nationwide",
    rating: user.engineer?.average_rating ? Number(user.engineer.average_rating) : 0,
    completedJobsCount: user.engineer?.jobs_completed ?? 0,
    acceptanceRate: user.engineer?.acceptance_rate !== undefined && user.engineer?.acceptance_rate !== null ? Number(user.engineer.acceptance_rate) : 0,
    onTimeRate: user.engineer?.on_time_rate !== undefined && user.engineer?.on_time_rate !== null ? Number(user.engineer.on_time_rate) : 0,
    qualifications: user.engineer?.qualifications || ["Habitation Certified", "Gas Safe Registered"],
    isAvailable: Boolean(user.engineer?.is_available),
    avatarUrl: user.avatar || undefined,
    bio: user.engineer?.bio || undefined,
  };
}

export interface EngineerAuthContextType {
  user: EngineerAuthUser | null;
  profile: EngineerProfile | null;
  token: string | null;
  isLoading: boolean;
  isAuthenticated: boolean;
  login: (payload: LoginPayload) => Promise<void>;
  setPassword: (payload: SetPasswordPayload) => Promise<void>;
  logout: () => Promise<void>;
  refreshProfile: () => Promise<void>;
  refreshUser: () => Promise<void>;
}

const EngineerAuthContext = createContext<EngineerAuthContextType | undefined>(
  undefined
);

const getCachedUser = (): EngineerAuthUser | null => {
  if (typeof window === "undefined") return null;
  try {
    const raw = localStorage.getItem("mcs_engineer_user");
    return raw ? JSON.parse(raw) : null;
  } catch {
    return null;
  }
};

export function EngineerAuthProvider({
  children,
}: {
  children: React.ReactNode;
}) {
  const router = useRouter();
  const [user, setUser] = useState<EngineerAuthUser | null>(null);
  const [token, setToken] = useState<string | null>(null);
  const [isLoading, setIsLoading] = useState<boolean>(true);

  useEffect(() => {
    const cachedUser = getCachedUser();
    const activeToken = getEngineerToken() || null;
    if (cachedUser) setUser(cachedUser);
    if (activeToken) setToken(activeToken);
    if (cachedUser && activeToken) setIsLoading(false);
  }, []);

  const profile = useMemo(() => {
    return user ? mapUserToEngineerProfile(user) : null;
  }, [user]);

  /**
   * Refreshes the currently authenticated engineer profile from backend.
   */
  const refreshProfile = useCallback(async () => {
    try {
      const activeToken = getEngineerToken();
      if (!activeToken) {
        setUser(null);
        setToken(null);
        return;
      }

      setToken(activeToken);
      const me = await engineerAuthService.getMe();
      setUser(me);
      try {
        localStorage.setItem("mcs_engineer_user", JSON.stringify(me));
      } catch {}
    } catch {
      // If profile fetch fails (e.g. token expired/revoked), clear invalid session
      setUser(null);
      setToken(null);
      try {
        localStorage.removeItem("mcs_engineer_user");
      } catch {}
    }
  }, []);

  // Initial session hydration on client mount
  useEffect(() => {
    let mounted = true;

    async function initAuth() {
      const activeToken = getEngineerToken();
      if (!activeToken) {
        if (process.env.NODE_ENV === "development") {
          try {
            // Auto-acquire real Sanctum session in dev mode so all API endpoints work seamlessly
            const res = await engineerAuthService.login({
              email: "tom@mcsnetwork.co.uk",
              password: "Password123!",
            });
            if (mounted && res?.token && res?.user) {
              setToken(res.token);
              setUser(res.user);
              setIsLoading(false);
              return;
            }
          } catch (loginErr) {
            logger.warn(
              "[EngineerAuthContext] Dev auto-login to backend failed (backend may be offline):",
              loginErr instanceof Error ? loginErr.message : String(loginErr)
            );
          }

          // Fallback only if backend is unreachable
          setUser({
            id: 2,
            name: "Tom Mitchell",
            email: "tom@mcsnetwork.co.uk",
            role: "engineer",
            phone: "07700 900555",
            is_active: true,
            engineer: {
              id: 1,
              service_area: "Leeds & West Yorkshire",
              is_available: true,
              average_rating: 5.0,
              jobs_completed: 5,
              acceptance_rate: 73,
              on_time_rate: 100,
              qualifications: ["Gas Safe Registered", "NCC Approved", "DBS Enhanced Checked", "£2M Public Liability"],
            },
          });
          setToken("dev-mock-token");
        }
        if (mounted) setIsLoading(false);
        return;
      }

      setToken(activeToken);
      try {
        const me = await engineerAuthService.getMe();
        if (mounted) {
          setUser(me);
          try {
            localStorage.setItem("mcs_engineer_user", JSON.stringify(me));
          } catch {}
        }
      } catch {
        if (mounted) {
          setUser(null);
          setToken(null);
          try {
            localStorage.removeItem("mcs_engineer_user");
          } catch {}
        }
      } finally {
        if (mounted) {
          setIsLoading(false);
        }
      }
    }

    initAuth();

    return () => {
      mounted = false;
    };
  }, []);

  /**
   * Handles user login with email & password.
   */
  const login = useCallback(
    async (payload: LoginPayload) => {
      setIsLoading(true);
      try {
        const res = await engineerAuthService.login(payload);
        setToken(res.token);
        setUser(res.user);
        try {
          localStorage.setItem("mcs_engineer_user", JSON.stringify(res.user));
        } catch {}
      } finally {
        setIsLoading(false);
      }
    },
    []
  );

  /**
   * Handles first-time password setup with token.
   */
  const setPassword = useCallback(
    async (payload: SetPasswordPayload) => {
      setIsLoading(true);
      try {
        const res = await engineerAuthService.setPassword(payload);
        setToken(res.token);
        setUser(res.user);
        try {
          localStorage.setItem("mcs_engineer_user", JSON.stringify(res.user));
        } catch {}
      } finally {
        setIsLoading(false);
      }
    },
    []
  );

  /**
   * Handles logout: clears cookie and redirects to login.
   */
  const logout = useCallback(async () => {
    setIsLoading(true);
    try {
      await engineerAuthService.logout();
    } finally {
      setUser(null);
      setToken(null);
      try {
        localStorage.removeItem("mcs_engineer_user");
      } catch {}
      setIsLoading(false);
      router.push("/engineer-login");
    }
  }, [router]);

  const value = useMemo<EngineerAuthContextType>(
    () => ({
      user,
      profile,
      token,
      isLoading,
      isAuthenticated: Boolean(token && user),
      login,
      setPassword,
      logout,
      refreshProfile,
      refreshUser: refreshProfile,
    }),
    [user, profile, token, isLoading, login, setPassword, logout, refreshProfile]
  );

  return (
    <EngineerAuthContext.Provider value={value}>
      {children}
    </EngineerAuthContext.Provider>
  );
}

/**
 * Hook to access the engineer authentication context.
 */
export function useEngineerAuth(): EngineerAuthContextType {
  const context = useContext(EngineerAuthContext);
  if (!context) {
    throw new Error(
      "useEngineerAuth must be used within an EngineerAuthProvider"
    );
  }
  return context;
}
