/**
 * @file src/app/dashboard/profile/page.tsx
 * @description Engineer Dashboard — Profile screen implementing Figma node-id=777-3400 & node-id=777-3968 with live API integration.
 */

"use client";

import { useEffect, useState, useCallback } from "react";
import { useSearchParams } from "next/navigation";
import { DashboardShell } from "@/components/dashboard/dashboard-shell";
import { ProfileView } from "@/components/dashboard/profile-view";
import { MOCK_ENGINEER_PROFILE } from "@/constants/dashboard";
import { useEngineerAuth } from "@/context/engineer-auth-context";
import {
  engineerDashboardService,
  mapApiProfileToEngineerProfile,
} from "@/lib/api/services/engineer-dashboard.service";
import type { EngineerProfile } from "@/interface/dashboard";
import { logger } from "@/lib/logger";
import { Loader2 } from "lucide-react";
import { toast } from "sonner";

export default function ProfilePage() {
  const searchParams = useSearchParams();
  const view = searchParams?.get("view");
  const initialView = view === "edit" ? "edit" : "details";

  const { profile: authProfile, refreshUser } = useEngineerAuth();
  const currentProfile = authProfile || MOCK_ENGINEER_PROFILE;

  const [profile, setProfile] = useState<EngineerProfile>(currentProfile);
  const [isLoading, setIsLoading] = useState<boolean>(true);

  const fetchProfile = useCallback(async () => {
    try {
      const data = await engineerDashboardService.getProfile();
      if (data) {
        setProfile(mapApiProfileToEngineerProfile(data));
      }
    } catch (err) {
      logger.warn("[ProfilePage] Falling back to auth profile:", err);
    } finally {
      setIsLoading(false);
    }
  }, []);

  useEffect(() => {
    fetchProfile();
  }, [fetchProfile]);

  const handleSaveProfile = async (updated: EngineerProfile) => {
    await engineerDashboardService.updateProfile({
      name: updated.name,
      phone: updated.phone,
      bio: updated.bio,
      service_area: updated.serviceArea,
    });
    setProfile(updated);
    toast.success("Profile saved successfully.");
    refreshUser?.();
  };

  return (
    <DashboardShell
      title="Profile"
      profile={profile}
      activeRoute="/dashboard/profile"
      hideBreadcrumb={initialView === "edit"}
    >
      {isLoading ? (
        <div className="py-20 flex flex-col items-center justify-center gap-3">
          <Loader2 className="w-8 h-8 animate-spin text-[#1c7d2e]" />
          <p className="text-xs font-semibold uppercase tracking-wider text-slate-400">
            Loading profile...
          </p>
        </div>
      ) : (
        <ProfileView
          initialProfile={profile}
          initialView={initialView}
          onSaveProfile={handleSaveProfile}
        />
      )}
    </DashboardShell>
  );
}
