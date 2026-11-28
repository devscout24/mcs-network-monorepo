/**
 * @file src/components/dashboard/profile-details-card.tsx
 * @description Engineer profile view matching Figma node-id=777-3400.
 */

import Link from "next/link";
import { Check, Star } from "lucide-react";
import { Button } from "@/components/ui/button";
import { cn } from "@/lib/utils";
import type { EngineerProfile } from "@/interface/dashboard";
import { MOCK_ENGINEER_PROFILE } from "@/constants/dashboard";

export interface ProfileDetailsCardProps {
  profile?: EngineerProfile;
  onEditProfile?: () => void;
  onOpenSettings?: () => void;
  className?: string;
}

export function ProfileDetailsCard({
  profile = MOCK_ENGINEER_PROFILE,
  onEditProfile,
  onOpenSettings,
  className,
}: ProfileDetailsCardProps) {
  return (
    <div className={cn("space-y-6 w-full", className)}>
      {/* Top Header Card matching Figma 777:3404 */}
      <div className="bg-white border border-[#edf1f3] rounded-2xl p-6 sm:p-8 shadow-xs flex items-center gap-6">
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

        <div className="space-y-1">
          <h2 className="text-xl sm:text-2xl font-bold text-[#111113]">
            {profile.name}
          </h2>
          <div className="flex items-center gap-1.5 text-xs sm:text-sm text-[#6b7280] mt-1">
            <div className="flex items-center gap-0.5 text-amber-500">
              {Array.from({ length: 5 }).map((_, i) => {
                const isFilled = profile.rating > 0 && i < Math.round(profile.rating);
                return (
                  <Star
                    key={i}
                    className={cn(
                      "w-3.5 h-3.5",
                      isFilled
                        ? "stroke-amber-500 fill-amber-400"
                        : "stroke-slate-300 fill-slate-100 text-slate-300"
                    )}
                  />
                );
              })}
            </div>
            <span className="font-semibold text-[#111113]">
              {profile.rating > 0 ? profile.rating.toFixed(1) : "—"}
            </span>
            <span>·</span>
            <span>{profile.completedJobsCount} jobs completed</span>
          </div>

          {profile.bio && (
            <p className="text-xs sm:text-sm text-[#6b7280] pt-1 leading-relaxed max-w-2xl">
              {profile.bio}
            </p>
          )}
        </div>
      </div>

      {/* Personal Details Card matching Figma 777:3415 */}
      <div className="bg-white border border-[#edf1f3] rounded-2xl p-6 sm:p-8 shadow-xs space-y-4">
        <h3 className="text-base font-bold text-[#111113]">Personal Details</h3>

        <div className="space-y-3.5 text-xs">
          <div>
            <p className="text-[11px] font-bold text-[#6b7280] uppercase tracking-wider">
              EMAIL
            </p>
            <p className="text-sm font-medium text-[#111113] mt-0.5">
              {profile.email}
            </p>
          </div>

          <div>
            <p className="text-[11px] font-bold text-[#6b7280] uppercase tracking-wider">
              PHONE
            </p>
            <p className="text-sm font-medium text-[#111113] mt-0.5">
              {profile.phone}
            </p>
          </div>

          <div>
            <p className="text-[11px] font-bold text-[#6b7280] uppercase tracking-wider">
              SERVICE AREA
            </p>
            <p className="text-sm font-medium text-[#111113] mt-0.5">
              {profile.serviceArea}
            </p>
          </div>
        </div>
      </div>

      {/* Qualifications & Documents matching Figma 777:3428 */}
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
      </div>

      {/* Performance Rates matching Figma 777:3440 */}
      <div className="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div className="bg-white border border-[#edf1f3] rounded-2xl p-6 shadow-xs">
          <p className="text-3xl font-extrabold text-[#111113]">
            {profile.acceptanceRate > 0 ? `${profile.acceptanceRate}%` : "—"}
          </p>
          <p className="text-xs text-[#6b7280] mt-1">Acceptance Rate</p>
        </div>

        <div className="bg-white border border-[#edf1f3] rounded-2xl p-6 shadow-xs">
          <p className="text-3xl font-extrabold text-[#111113]">
            {profile.onTimeRate > 0 ? `${profile.onTimeRate}%` : "—"}
          </p>
          <p className="text-xs text-[#6b7280] mt-1">On-Time Rate</p>
        </div>

        <div className="bg-white border border-[#edf1f3] rounded-2xl p-6 shadow-xs">
          <p className="text-3xl font-extrabold text-[#111113]">
            {profile.rating > 0 ? `${profile.rating.toFixed(1)}★` : "—"}
          </p>
          <p className="text-xs text-[#6b7280] mt-1">Average Rating</p>
        </div>
      </div>

      {/* Action Buttons matching Figma 777:3452 & 1185-2523 */}
      <div className="flex flex-wrap items-center gap-3 pt-2">
        <Button
          type="button"
          variant="outline"
          onClick={onEditProfile}
          className="rounded-full px-6 text-sm font-semibold h-11 border-slate-200 text-[#111113] hover:bg-slate-50 transition-colors cursor-pointer"
        >
          Edit Profile
        </Button>

        <Button
          type="button"
          variant="outline"
          onClick={onOpenSettings}
          className="rounded-full px-6 text-sm font-semibold h-11 border-slate-200 text-[#111113] hover:bg-slate-50 transition-colors cursor-pointer"
        >
          Settings
        </Button>

        <Button
          asChild
          variant="outline"
          className="rounded-full px-6 text-sm font-semibold h-11 border-slate-200 text-[#111113] hover:bg-slate-50 transition-colors cursor-pointer"
        >
          <Link href="/dashboard/booking-link">
            Booking Link
          </Link>
        </Button>
      </div>
    </div>
  );
}
