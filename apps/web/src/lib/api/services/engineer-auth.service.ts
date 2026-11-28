/**
 * @file src/lib/api/services/engineer-auth.service.ts
 * @description Authentication service repository for the certified mobile engineer portal.
 */

import { apiClient } from "../client";
import { setEngineerToken, removeEngineerToken, getEngineerToken } from "@/lib/auth/cookies";
import type {
  EngineerAuthResponseData,
  EngineerAuthUser,
  LoginPayload,
  SetPasswordPayload,
} from "@/interface/engineer";

export const engineerAuthService = {
  /**
   * Authenticate an engineer with email & password, storing the Sanctum Bearer token in a secure cookie.
   */
  async login(payload: LoginPayload): Promise<EngineerAuthResponseData> {
    const res = await apiClient<EngineerAuthResponseData>("/engineer/login", {
      method: "POST",
      body: payload,
    });

    if (res.data?.token) {
      setEngineerToken(res.data.token);
    }

    return res.data;
  },

  /**
   * First-time password creation using the invitation token received via welcome email.
   */
  async setPassword(payload: SetPasswordPayload): Promise<EngineerAuthResponseData> {
    const res = await apiClient<EngineerAuthResponseData>("/engineer/set-password", {
      method: "POST",
      body: {
        token: payload.token,
        password: payload.password,
        password_confirmation: payload.password_confirmation,
      },
    });

    if (res.data?.token) {
      setEngineerToken(res.data.token);
    }

    return res.data;
  },

  /**
   * Verify an onboarding invitation token and retrieve the candidate's account details.
   */
  async verifyOnboardingToken(token: string): Promise<{ email?: string; name?: string; valid: boolean }> {
    const res = await apiClient<{ email?: string; name?: string; valid: boolean }>(
      `/engineer/verify-token?token=${encodeURIComponent(token)}`,
      { method: "GET" }
    );
    return res.data;
  },

  /**
   * Fetch the currently authenticated engineer profile and details.
   */
  async getMe(): Promise<EngineerAuthUser> {
    const res = await apiClient<EngineerAuthUser>("/engineer/me", {
      method: "GET",
    });

    return res.data;
  },

  /**
   * Revoke the active Sanctum session and clear the engineer cookie.
   */
  async logout(): Promise<void> {
    try {
      await apiClient("/engineer/logout", {
        method: "POST",
      });
    } catch {
      // Even if network or session is already expired, ensure client cookie is wiped
    } finally {
      removeEngineerToken();
    }
  },

  /**
   * Request password reset instructions via email.
   */
  async forgotPassword(email: string): Promise<{ message?: string }> {
    const res = await apiClient<{ message?: string }>("/engineer/forgot-password", {
      method: "POST",
      body: { email },
    });

    return res;
  },

  /**
   * Reset engineer password using token and email.
   */
  async resetPassword(payload: {
    token: string;
    email: string;
    password: string;
    password_confirmation: string;
  }): Promise<{ message?: string }> {
    const res = await apiClient<{ message?: string }>("/engineer/reset-password", {
      method: "POST",
      body: payload,
    });

    return res;
  },

  /**
   * Check if an active engineer token exists in cookies.
   */
  hasToken(): boolean {
    return Boolean(getEngineerToken());
  },
};
