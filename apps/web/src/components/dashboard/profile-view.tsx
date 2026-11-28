/**
 * @file src/components/dashboard/profile-view.tsx
 * @description Profile screen composite view managing Profile Details and Edit Profile matching Figma node-id=777-3400 & node-id=777-3968.
 */

"use client";

import { useState, useEffect } from "react";
import { useRouter } from "next/navigation";
import { toast } from "sonner";
import { ProfileDetailsCard } from "./profile-details-card";
import { EditProfileCard } from "./edit-profile-card";
import type { EngineerProfile } from "@/interface/dashboard";
import { MOCK_ENGINEER_PROFILE } from "@/constants/dashboard";
import { engineerDashboardService } from "@/lib/api/services/engineer-dashboard.service";
import { cn } from "@/lib/utils";

export interface ProfileViewProps {
  initialProfile?: EngineerProfile;
  initialView?: "details" | "edit";
  onSaveProfile?: (profile: EngineerProfile) => Promise<void> | void;
  className?: string;
}

export function ProfileView({
  initialProfile = MOCK_ENGINEER_PROFILE,
  initialView = "details",
  onSaveProfile,
  className,
}: ProfileViewProps) {
  const router = useRouter();
  const [currentView, setCurrentView] = useState<"details" | "edit">(initialView);
  const [profile, setProfile] = useState<EngineerProfile>(initialProfile);

  useEffect(() => {
    setProfile(initialProfile);
  }, [initialProfile]);

  useEffect(() => {
    setCurrentView(initialView);
  }, [initialView]);

  const handleSaveProfile = async (updated: EngineerProfile) => {
    try {
      setProfile(updated);
      if (onSaveProfile) {
        await onSaveProfile(updated);
      } else {
        await engineerDashboardService.updateProfile({
          name: updated.name,
          phone: updated.phone,
          bio: updated.bio,
          service_area: updated.serviceArea,
        });
        toast.success("Profile updated successfully.");
      }
      if (initialView === "edit") {
        router.push("/dashboard/profile");
      } else {
        setCurrentView("details");
      }
    } catch (err: unknown) {
      const msg = err instanceof Error ? err.message : "Failed to save profile.";
      toast.error(msg);
    }
  };

  const handleBack = () => {
    if (initialView === "edit") {
      router.push("/dashboard/profile");
    } else {
      setCurrentView("details");
    }
  };

  return (
    <div className={cn("animate-in fade-in duration-200", className)}>
      {currentView === "details" ? (
        <ProfileDetailsCard
          profile={profile}
          onEditProfile={() => setCurrentView("edit")}
          onOpenSettings={() => router.push("/dashboard/profile/settings")}
        />
      ) : (
        <EditProfileCard
          initialProfile={profile}
          onBack={handleBack}
          onSaveProfile={handleSaveProfile}
        />
      )}
    </div>
  );
}
