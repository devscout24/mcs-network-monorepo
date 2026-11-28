"use client";

import React from "react";
import { Camera, Loader2, X } from "lucide-react";
import { normalizeImageUrl } from "@/lib/api/utils";
import { cn } from "@/lib/utils";

interface JobPhotoProofSectionProps {
  photos: Array<{ id: number; photo_url: string; caption?: string | null }>;
  isCompleted: boolean;
  isNew: boolean;
  isUploadingPhoto: boolean;
  isDeletingPhotoId: number | null;
  onPhotoSelect: (e: React.ChangeEvent<HTMLInputElement>) => void;
  onDeletePhoto: (photoId: number) => void;
  fileInputRef: React.RefObject<HTMLInputElement | null>;
}

export function JobPhotoProofSection({
  photos,
  isCompleted,
  isNew,
  isUploadingPhoto,
  isDeletingPhotoId,
  onPhotoSelect,
  onDeletePhoto,
  fileInputRef,
}: JobPhotoProofSectionProps) {
  return (
    <div className="mt-6 pt-2">
      <p className="text-[11px] font-bold text-[#6b7280] uppercase tracking-wider mb-3">
        PHOTO PROOF
      </p>

      <input
        ref={fileInputRef}
        type="file"
        accept="image/*"
        className="hidden"
        onChange={onPhotoSelect}
      />

      <div className="flex flex-wrap items-center gap-3">
        {photos.map((photo) => (
          <div
            key={photo.id}
            className="w-28 h-24 rounded-2xl overflow-hidden relative border border-slate-200 bg-slate-50 shadow-2xs group shrink-0"
          >
            {/* eslint-disable-next-line @next/next/no-img-element */}
            <img
              src={normalizeImageUrl(photo.photo_url)}
              alt={photo.caption || "Inspection photo proof"}
              className="w-full h-full object-cover"
            />
            {!isCompleted && (
              <button
                type="button"
                onClick={() => onDeletePhoto(photo.id)}
                disabled={isDeletingPhotoId === photo.id}
                className="absolute top-1.5 right-1.5 w-6 h-6 rounded-full bg-black/60 hover:bg-red-600 text-white flex items-center justify-center transition-colors shadow-xs cursor-pointer"
                title="Remove photo"
              >
                {isDeletingPhotoId === photo.id ? (
                  <Loader2 className="w-3.5 h-3.5 animate-spin" />
                ) : (
                  <X className="w-3.5 h-3.5" />
                )}
              </button>
            )}
          </div>
        ))}

        {!isCompleted && (
          <button
            type="button"
            onClick={() => fileInputRef.current?.click()}
            disabled={isUploadingPhoto || isNew}
            className={cn(
              "w-40 h-24 rounded-2xl bg-[#f6f8f8] border border-dashed border-slate-200 flex flex-col items-center justify-center gap-1.5 text-[#6b7280] transition-all",
              isNew
                ? "opacity-60 cursor-not-allowed"
                : "hover:border-slate-400 hover:text-[#111113] cursor-pointer"
            )}
          >
            {isUploadingPhoto ? (
              <Loader2 className="w-5 h-5 animate-spin text-[#1c7d2e]" />
            ) : (
              <Camera className="w-5 h-5 text-[#6b7280]" />
            )}
            <span className="text-xs font-medium text-[#6b7280]">
              {isUploadingPhoto ? "Uploading..." : "Add Photo"}
            </span>
          </button>
        )}

        {isCompleted && photos.length === 0 && (
          <p className="text-xs text-[#6b7280]">
            No photos attached to this inspection.
          </p>
        )}
      </div>
    </div>
  );
}
