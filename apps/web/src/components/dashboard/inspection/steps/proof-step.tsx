/**
 * @file src/components/dashboard/inspection/steps/proof-step.tsx
 * @description Screen 18: Job proof (video upload & photo gallery) matching Figma node 1366-137.
 * Supports up to 250MB continuous walkaround video and photo proof evidence.
 * Integrates with inspectionService.uploadMedia and inspectionService.deleteMedia.
 */

"use client";

import React, { useRef, useState } from "react";
import { useFormContext } from "react-hook-form";
import {
  Video,
  Image as ImageIcon,
  UploadCloud,
  Trash2,
  CheckCircle2,
  Loader2,
  AlertCircle,
} from "lucide-react";
import { toast } from "sonner";
import { logger } from "@/lib/logger";
import { inspectionService } from "@/lib/api/services/inspection.service";
import type { InspectionFormData, InspectionMediaItem } from "@/interface/inspection";

export interface ProofStepProps {
  jobId?: string | number;
}

export function ProofStep({ jobId }: ProofStepProps) {
  const { watch, setValue } = useFormContext<InspectionFormData>();
  const fileInputVideoRef = useRef<HTMLInputElement>(null);
  const fileInputPhotoRef = useRef<HTMLInputElement>(null);

  const [isUploadingVideo, setIsUploadingVideo] = useState<boolean>(false);
  const [isUploadingPhoto, setIsUploadingPhoto] = useState<boolean>(false);
  const [uploadStatus, setUploadStatus] = useState<string | null>(null);

  const videoProof = watch("videoProof");
  const photoProof = watch("photoProof") || [];

  const isMock = !jobId || String(jobId).startsWith("job-") || String(jobId) === "demo";

  // Trigger file pickers
  const handleTriggerVideoPicker = () => {
    fileInputVideoRef.current?.click();
  };

  const handleTriggerPhotoPicker = () => {
    fileInputPhotoRef.current?.click();
  };

  // Handle Video Selection
  const handleVideoFileChange = async (e: React.ChangeEvent<HTMLInputElement>) => {
    const file = e.target.files?.[0];
    if (!file) return;

    if (isMock) {
      const sizeMB = (file.size / (1024 * 1024)).toFixed(1);
      setValue(
        "videoProof",
        {
          id: `vid-${Date.now()}`,
          type: "video",
          name: file.name,
          url: URL.createObjectURL(file),
          size: `${sizeMB} MB`,
        },
        { shouldValidate: true, shouldDirty: true }
      );
      toast.success("Walkaround video selected!");
      if (fileInputVideoRef.current) fileInputVideoRef.current.value = "";
      return;
    }

    try {
      setIsUploadingVideo(true);
      const sizeMB = (file.size / (1024 * 1024)).toFixed(1);
      setUploadStatus(`Uploading walkaround video (${sizeMB} MB)...`);

      const res = await inspectionService.uploadMedia(jobId, file, file.name);

      setValue(
        "videoProof",
        {
          id: String(res.id),
          type: "video",
          name: file.name,
          url: res.url,
          size: `${sizeMB} MB`,
        },
        { shouldValidate: true, shouldDirty: true }
      );

      toast.success("Inspection walkaround video uploaded successfully!");
    } catch (err: unknown) {
      logger.error("Video upload failed", err);
      const message = err instanceof Error ? err.message : "Failed to upload video. Please ensure file is under 2 GB.";
      toast.error(message);
    } finally {
      setIsUploadingVideo(false);
      setUploadStatus(null);
      if (fileInputVideoRef.current) fileInputVideoRef.current.value = "";
    }
  };

  // Handle Photo Selection
  const handlePhotoFileChange = async (e: React.ChangeEvent<HTMLInputElement>) => {
    const files = e.target.files;
    if (!files || files.length === 0) return;

    const fileList = Array.from(files);

    if (isMock) {
      const newItems: InspectionMediaItem[] = fileList.map((f, idx) => ({
        id: `ph-${Date.now()}-${idx}`,
        type: "photo",
        name: f.name,
        url: URL.createObjectURL(f),
        size: `${(f.size / (1024 * 1024)).toFixed(1)} MB`,
      }));

      setValue("photoProof", [...photoProof, ...newItems], {
        shouldValidate: true,
        shouldDirty: true,
      });
      toast.success(`${fileList.length} photo(s) added!`);
      if (fileInputPhotoRef.current) fileInputPhotoRef.current.value = "";
      return;
    }

    try {
      setIsUploadingPhoto(true);
      setUploadStatus(`Uploading ${fileList.length} photo(s)...`);

      const uploadedItems: InspectionMediaItem[] = [];
      for (const file of fileList) {
        const res = await inspectionService.uploadMedia(jobId, file, file.name);
        uploadedItems.push({
          id: String(res.id),
          type: "photo",
          name: file.name,
          url: res.url,
          size: `${(file.size / (1024 * 1024)).toFixed(1)} MB`,
        });
      }

      setValue("photoProof", [...photoProof, ...uploadedItems], {
        shouldValidate: true,
        shouldDirty: true,
      });

      toast.success(`${uploadedItems.length} inspection photo(s) uploaded successfully!`);
    } catch (err: unknown) {
      logger.error("Photo upload failed", err);
      const message = err instanceof Error ? err.message : "Failed to upload inspection photo(s).";
      toast.error(message);
    } finally {
      setIsUploadingPhoto(false);
      setUploadStatus(null);
      if (fileInputPhotoRef.current) fileInputPhotoRef.current.value = "";
    }
  };

  // Remove Video
  const handleRemoveVideo = async () => {
    if (!videoProof) return;

    if (!isMock && !videoProof.id.startsWith("vid-")) {
      try {
        await inspectionService.deleteMedia(jobId, videoProof.id);
      } catch (err) {
        logger.warn("Server delete media failed:", err);
      }
    }

    setValue("videoProof", null, { shouldValidate: true, shouldDirty: true });
    toast.info("Walkaround video removed.");
  };

  // Remove Photo
  const handleRemovePhoto = async (id: string) => {
    if (!isMock && !id.startsWith("ph-")) {
      try {
        await inspectionService.deleteMedia(jobId, id);
      } catch (err) {
        logger.warn("Server delete photo failed:", err);
      }
    }

    setValue(
      "photoProof",
      photoProof.filter((p) => p.id !== id),
      { shouldValidate: true, shouldDirty: true }
    );
    toast.info("Inspection photo removed.");
  };

  return (
    <div className="space-y-6 animate-in fade-in duration-200">
      <div>
        <h2 className="text-xl sm:text-2xl font-extrabold text-[#0F172A]">
          Job proof
        </h2>
        <p className="text-xs sm:text-sm text-[#64748B] mt-1">
          The video or photo gallery is the verified proof of the job. MCS Network reviews this media before sign-off release.
        </p>
      </div>

      {/* Hidden native file inputs */}
      <input
        ref={fileInputVideoRef}
        type="file"
        accept="video/mp4,video/quicktime,video/webm,video/*"
        onChange={handleVideoFileChange}
        className="hidden"
      />
      <input
        ref={fileInputPhotoRef}
        type="file"
        accept="image/*"
        multiple
        onChange={handlePhotoFileChange}
        className="hidden"
      />

      {/* Active Upload Status Banner */}
      {uploadStatus && (
        <div className="p-3.5 rounded-xl bg-blue-50 border border-blue-200 text-blue-900 flex items-center gap-2.5 text-xs font-bold animate-pulse">
          <Loader2 className="w-4 h-4 animate-spin text-blue-600 shrink-0" />
          <span>{uploadStatus}</span>
        </div>
      )}

      {/* Frame 09b: MCS Rejection Feedback Alert Banner */}
      <div className="p-4 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 flex items-start gap-3">
        <div className="w-5 h-5 rounded-full bg-amber-100 text-amber-700 flex items-center justify-center shrink-0 mt-0.5 font-black text-xs">
          i
        </div>
        <div className="text-xs leading-relaxed">
          <strong className="font-extrabold text-amber-900 block mb-0.5">
            Proof Requirement Guidance:
          </strong>
          <span className="text-amber-800">
            A continuous video walkaround showing gas tightness check, road lights, battery rest voltage, and underbody condition satisfies verification requirements. Alternatively, upload close-up photos of key checkpoints.
          </span>
        </div>
      </div>

      <div className="grid grid-cols-1 sm:grid-cols-2 gap-5">
        {/* Video Card */}
        <div className="p-5 sm:p-6 rounded-2xl bg-white border border-[#E2E8F0] shadow-xs flex flex-col justify-between space-y-4">
          <div>
            <div className="flex items-center justify-between mb-2">
              <h3 className="text-base font-extrabold text-[#0F172A] flex items-center gap-2">
                <Video className="w-4 h-4 text-[#15803D]" />
                <span>Video of the job</span>
              </h3>
              {videoProof && (
                <span className="inline-flex items-center gap-1 text-[11px] font-bold px-2 py-0.5 rounded-full bg-[#DCFCE7] text-[#15803D]">
                  <CheckCircle2 className="w-3 h-3 text-[#15803D]" />
                  <span>Uploaded</span>
                </span>
              )}
            </div>
            <p className="text-xs text-[#64748B]">
              Upload a continuous walkaround video showing gas tightness, electrical tests, and vehicle exterior.
            </p>
          </div>

          <div className="p-4 rounded-xl border border-dashed border-[#CBD5E1] bg-[#F8FAFC] text-center">
            {isUploadingVideo ? (
              <div className="space-y-3 py-4">
                <Loader2 className="w-8 h-8 animate-spin text-[#15803D] mx-auto" />
                <p className="text-xs font-bold text-[#0F172A]">Processing video upload...</p>
                <p className="text-[11px] text-[#64748B]">Please keep this page open while uploading.</p>
              </div>
            ) : videoProof ? (
              <div className="space-y-2">
                <div className="w-10 h-10 rounded-full bg-[#DCFCE7] text-[#15803D] flex items-center justify-center mx-auto">
                  <Video className="w-5 h-5" />
                </div>
                <div>
                  <p className="text-xs font-bold text-[#0F172A] truncate max-w-[240px] mx-auto">
                    {videoProof.name}
                  </p>
                  <p className="text-[11px] text-[#64748B]">{videoProof.size}</p>
                </div>
                <button
                  type="button"
                  onClick={handleRemoveVideo}
                  className="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg border border-red-200 bg-red-50 text-red-600 text-xs font-bold hover:bg-red-100 transition-colors cursor-pointer"
                >
                  <Trash2 className="w-3.5 h-3.5" />
                  <span>Remove video</span>
                </button>
              </div>
            ) : (
              <div className="space-y-3">
                <div className="w-10 h-10 rounded-full bg-white border border-[#CBD5E1] text-[#64748B] flex items-center justify-center mx-auto shadow-xs">
                  <UploadCloud className="w-5 h-5 text-[#15803D]" />
                </div>
                <p className="text-xs text-[#64748B]">MP4, MOV or WEBM format (up to 2 GB)</p>
                <button
                  type="button"
                  onClick={handleTriggerVideoPicker}
                  className="px-4 py-2.5 rounded-xl bg-[#15803D] hover:bg-[#166534] active:bg-[#14532D] text-white text-xs font-bold shadow-xs transition-colors cursor-pointer"
                >
                  Choose a video
                </button>
              </div>
            )}
          </div>
        </div>

        {/* Photos Card */}
        <div className="p-5 sm:p-6 rounded-2xl bg-white border border-[#E2E8F0] shadow-xs flex flex-col justify-between space-y-4">
          <div>
            <div className="flex items-center justify-between mb-2">
              <h3 className="text-base font-extrabold text-[#0F172A] flex items-center gap-2">
                <ImageIcon className="w-4 h-4 text-[#15803D]" />
                <span>Photos of the job</span>
              </h3>
              <span className="text-xs font-semibold px-2 py-0.5 rounded-full bg-[#F1F5F9] text-[#64748B] border border-[#CBD5E1]">
                {photoProof.length} added
              </span>
            </div>
            <p className="text-xs text-[#64748B]">
              Add close-up photos of dampers, gas regulator, battery rest voltage, or any highlighted advisories.
            </p>
          </div>

          <div className="space-y-3">
            {isUploadingPhoto ? (
              <div className="p-6 rounded-xl border border-dashed border-[#CBD5E1] bg-[#F8FAFC] text-center space-y-2">
                <Loader2 className="w-6 h-6 animate-spin text-[#15803D] mx-auto" />
                <p className="text-xs font-bold text-[#0F172A]">Uploading photos...</p>
              </div>
            ) : photoProof.length > 0 ? (
              <div className="grid grid-cols-3 gap-2">
                {photoProof.map((ph, idx) => (
                  <div
                    key={ph.id || idx}
                    className="relative group rounded-lg overflow-hidden border border-[#CBD5E1] bg-[#F8FAFC] aspect-video flex items-center justify-center p-2 text-center"
                  >
                    {ph.url && (ph.url.startsWith("http") || ph.url.startsWith("blob:") || ph.url.startsWith("/")) ? (
                      <img
                        src={ph.url}
                        alt={ph.name || `Photo ${idx + 1}`}
                        className="absolute inset-0 w-full h-full object-cover"
                      />
                    ) : (
                      <span className="text-[10px] font-bold text-[#64748B]">
                        Photo {idx + 1}
                      </span>
                    )}
                    <button
                      type="button"
                      onClick={() => handleRemovePhoto(ph.id)}
                      className="absolute inset-0 bg-black/60 text-white opacity-0 group-hover:opacity-100 flex items-center justify-center transition-opacity cursor-pointer z-10"
                    >
                      <Trash2 className="w-4 h-4 text-red-400" />
                    </button>
                  </div>
                ))}
              </div>
            ) : (
              <div className="p-4 rounded-xl border border-dashed border-[#CBD5E1] bg-[#F8FAFC] text-center">
                <p className="text-xs text-[#64748B]">No additional photos added yet</p>
              </div>
            )}

            <button
              type="button"
              disabled={isUploadingPhoto}
              onClick={handleTriggerPhotoPicker}
              className="w-full py-2.5 px-4 rounded-xl border border-[#CBD5E1] bg-white hover:bg-slate-50 text-xs font-bold text-[#0F172A] transition-colors shadow-xs cursor-pointer disabled:opacity-50"
            >
              Add photos
            </button>
          </div>
        </div>
      </div>
    </div>
  );
}
