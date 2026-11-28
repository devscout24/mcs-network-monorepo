/**
 * @file src/components/dashboard/edit-profile-card.tsx
 * @description Edit Profile form matching Figma node-id=777-3968.
 */

"use client";

import { useState, useRef, useEffect } from "react";
import { ChevronLeft, Check, Loader2 } from "lucide-react";
import { toast } from "sonner";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { cn } from "@/lib/utils";
import type { EngineerProfile } from "@/interface/dashboard";
import { MOCK_ENGINEER_PROFILE } from "@/constants/dashboard";
import { engineerDashboardService } from "@/lib/api/services/engineer-dashboard.service";

export interface EditProfileCardProps {
  initialProfile?: EngineerProfile;
  onBack?: () => void;
  onSaveProfile?: (profile: EngineerProfile) => Promise<void> | void;
  className?: string;
}

export function EditProfileCard({
  initialProfile = MOCK_ENGINEER_PROFILE,
  onBack,
  onSaveProfile,
  className,
}: EditProfileCardProps) {
  const [profile, setProfile] = useState<EngineerProfile>(initialProfile);
  const [isUploadingAvatar, setIsUploadingAvatar] = useState(false);
  const [isSaving, setIsSaving] = useState(false);
  const avatarInputRef = useRef<HTMLInputElement>(null);

  useEffect(() => {
    setProfile(initialProfile);
  }, [initialProfile]);

  const bioLength = (profile.bio || "").length;
  const maxBioLength = 150;

  const handleAvatarChange = async (e: React.ChangeEvent<HTMLInputElement>) => {
    const file = e.target.files?.[0];
    if (!file) return;

    if (!file.type.startsWith("image/")) {
      toast.error("Please upload an image file (JPEG, PNG, WEBP).");
      return;
    }
    if (file.size > 5 * 1024 * 1024) {
      toast.error("Image file size must be less than 5MB.");
      return;
    }

    try {
      setIsUploadingAvatar(true);
      const res = await engineerDashboardService.uploadAvatar(file);
      if (res?.avatar) {
        setProfile((prev) => ({ ...prev, avatarUrl: res.avatar }));
        toast.success("Profile photo updated successfully.");
      }
    } catch (err: unknown) {
      const msg = err instanceof Error ? err.message : "Failed to upload avatar.";
      toast.error(msg);
    } finally {
      setIsUploadingAvatar(false);
      if (avatarInputRef.current) {
        avatarInputRef.current.value = "";
      }
    }
  };

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    try {
      setIsSaving(true);
      if (onSaveProfile) {
        await onSaveProfile(profile);
      }
    } catch (err: unknown) {
      const msg = err instanceof Error ? err.message : "Failed to update profile.";
      toast.error(msg);
    } finally {
      setIsSaving(false);
    }
  };

  return (
    <div className={cn("space-y-6 w-full max-w-[1110px]", className)}>
      {/* Hidden Avatar File Input */}
      <input
        ref={avatarInputRef}
        type="file"
        accept="image/*"
        className="hidden"
        onChange={handleAvatarChange}
      />

      {/* Breadcrumb Header matching Figma 777:3972 */}
      <div className="flex items-center gap-3">
        <button
          type="button"
          onClick={onBack}
          aria-label="Back to Profile"
          className="w-10 h-10 rounded-full border border-slate-200 bg-white flex items-center justify-center text-[#111113] hover:bg-slate-50 transition-colors cursor-pointer shadow-xs"
        >
          <ChevronLeft className="w-4 h-4" />
        </button>
        <span className="text-sm font-medium text-[#44444a]">
          Profile / Edit Profile
        </span>
      </div>

      <form onSubmit={handleSubmit} className="space-y-6">
        {/* Identity & Short Bio Card matching Figma 777:3968 */}
        <div className="bg-white border border-[#edf1f3] rounded-2xl p-6 sm:p-8 shadow-xs space-y-6">
          <div className="flex items-center gap-5">
            <div className="w-16 h-16 sm:w-20 sm:h-20 rounded-full bg-[#0b1f3a] text-white font-extrabold text-2xl flex items-center justify-center shrink-0 shadow-xs overflow-hidden">
              {profile.avatarUrl ? (
                // eslint-disable-next-line @next/next/no-img-element
                <img
                  src={profile.avatarUrl}
                  alt={profile.name}
                  className="w-full h-full object-cover"
                />
              ) : (
                profile.initials
              )}
            </div>
            <Button
              type="button"
              variant="outline"
              onClick={() => avatarInputRef.current?.click()}
              disabled={isUploadingAvatar}
              className="rounded-full px-6 h-10 text-xs sm:text-sm font-semibold border-slate-200 text-[#111113] hover:bg-slate-50 cursor-pointer shadow-none flex items-center gap-2"
            >
              {isUploadingAvatar ? (
                <>
                  <Loader2 className="w-3.5 h-3.5 animate-spin" />
                  <span>Uploading...</span>
                </>
              ) : (
                <span>Change Photo</span>
              )}
            </Button>
          </div>

          <div className="space-y-5">
            {/* Full Name */}
            <div className="space-y-1.5">
              <Label htmlFor="fullName" className="text-xs font-semibold text-[#111113]">
                Full Name
              </Label>
              <Input
                id="fullName"
                type="text"
                value={profile.name}
                onChange={(e) => setProfile({ ...profile, name: e.target.value })}
                className="w-full h-11 rounded-xl border-slate-200 text-sm font-medium text-[#111113] focus:border-[#1c7d2e]"
              />
            </div>

            {/* Short bio */}
            <div className="space-y-1.5">
              <Label htmlFor="shortBio" className="text-xs font-semibold text-[#111113]">
                Short bio
              </Label>
              <textarea
                id="shortBio"
                rows={2}
                maxLength={maxBioLength}
                value={profile.bio || ""}
                onChange={(e) => setProfile({ ...profile, bio: e.target.value })}
                className="w-full rounded-xl border border-slate-200 text-sm font-medium text-[#111113] p-3 sm:px-4 sm:py-3 focus:border-[#1c7d2e] focus:outline-none focus:ring-1 focus:ring-[#1c7d2e] resize-none leading-relaxed"
                placeholder="Brief introduction displayed to customers who scan your flyer QR code."
              />
              <p className="text-xs text-[#6b7280]">
                Shown to customers who book through your QR link. {bioLength} / {maxBioLength} characters.
              </p>
            </div>
          </div>
        </div>

        {/* Personal Details Card matching Figma 777:3987 */}
        <div className="bg-white border border-[#edf1f3] rounded-2xl p-6 sm:p-8 shadow-xs space-y-4">
          <h3 className="text-base font-bold text-[#111113]">
            Personal Details
          </h3>

          <div className="space-y-4">
            <div className="space-y-1.5">
              <Label htmlFor="email" className="text-xs font-semibold text-[#111113]">
                Email Address
              </Label>
              <Input
                id="email"
                type="email"
                value={profile.email}
                onChange={(e) => setProfile({ ...profile, email: e.target.value })}
                className="w-full h-11 rounded-xl border-slate-200 text-sm font-medium text-[#111113] focus:border-[#1c7d2e]"
              />
            </div>

            <div className="space-y-1.5">
              <Label htmlFor="phone" className="text-xs font-semibold text-[#111113]">
                Phone Number
              </Label>
              <Input
                id="phone"
                type="tel"
                value={profile.phone}
                onChange={(e) => setProfile({ ...profile, phone: e.target.value })}
                className="w-full h-11 rounded-xl border-slate-200 text-sm font-medium text-[#111113] focus:border-[#1c7d2e]"
              />
            </div>

            <div className="space-y-1.5">
              <Label htmlFor="serviceArea" className="text-xs font-semibold text-[#111113]">
                Service Area
              </Label>
              <Input
                id="serviceArea"
                type="text"
                value={profile.serviceArea}
                onChange={(e) => setProfile({ ...profile, serviceArea: e.target.value })}
                className="w-full h-11 rounded-xl border-slate-200 text-sm font-medium text-[#111113] focus:border-[#1c7d2e]"
              />
            </div>
          </div>
        </div>

        {/* Verified Qualifications Card matching Figma 777:4002 */}
        <div className="bg-white border border-[#edf1f3] rounded-2xl p-6 sm:p-8 shadow-xs space-y-4">
          <h3 className="text-base font-bold text-[#111113]">
            Qualifications &amp; Documents
          </h3>

          <div className="space-y-2.5">
            {profile.qualifications.map((doc, idx) => (
              <div key={idx} className="flex items-center gap-3">
                <Check className="w-4 h-4 text-[#1c7d2e] stroke-[3] shrink-0" />
                <span className="text-sm font-medium text-[#111113]">{doc}</span>
              </div>
            ))}
          </div>

          <p className="text-xs text-[#6b7280] pt-4 border-t border-slate-100 leading-relaxed">
            These are verified by MCS Network and can&apos;t be self-edited. To update a qualification or document, contact the MCS Network team.
          </p>
        </div>

        {/* Actions matching Figma 777:4014 */}
        <div className="flex items-center gap-3 pt-2">
          <Button
            type="button"
            variant="outline"
            onClick={onBack}
            className="rounded-full px-8 text-xs sm:text-sm font-semibold h-11 border-slate-200 text-[#111113] hover:bg-slate-50 cursor-pointer shadow-none"
          >
            Cancel
          </Button>

          <Button
            type="submit"
            disabled={isSaving}
            className="rounded-full px-8 text-xs sm:text-sm font-semibold h-11 bg-[#1c7d2e] hover:bg-[#166524] text-white shadow-xs transition-colors cursor-pointer disabled:opacity-70 flex items-center gap-2"
          >
            {isSaving ? (
              <>
                <Loader2 className="w-4 h-4 animate-spin" />
                <span>Saving...</span>
              </>
            ) : (
              <span>Save Changes</span>
            )}
          </Button>
        </div>
      </form>
    </div>
  );
}
