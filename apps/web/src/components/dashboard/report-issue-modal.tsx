/**
 * @file src/components/dashboard/report-issue-modal.tsx
 * @description Modal dialog enabling mobile engineers to report job delays, accessibility issues, or site hazards.
 */

"use client";

import { useState } from "react";
import { AlertTriangle, Loader2, X } from "lucide-react";
import { Button } from "@/components/ui/button";
import { Label } from "@/components/ui/label";
import { apiClient } from "@/lib/api/client";
import { toast } from "sonner";

export interface ReportIssueModalProps {
  isOpen: boolean;
  onClose: () => void;
  jobId: string | number;
  jobReference?: string;
}

const ISSUE_CATEGORIES = [
  "Customer not present / No answer",
  "Vehicle inaccessible / Locked storage",
  "Vehicle condition / Unsafe to work",
  "Severe weather / Site safety hazard",
  "Incorrect vehicle details",
  "Other delay or operational issue",
] as const;

export function ReportIssueModal({
  isOpen,
  onClose,
  jobId,
  jobReference,
}: ReportIssueModalProps) {
  const [category, setCategory] = useState<string>(ISSUE_CATEGORIES[0]);
  const [description, setDescription] = useState<string>("");
  const [isSubmitting, setIsSubmitting] = useState<boolean>(false);

  if (!isOpen) return null;

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!description.trim()) {
      toast.error("Please provide a description of the issue.");
      return;
    }

    try {
      setIsSubmitting(true);
      await apiClient(`/engineer/jobs/${jobId}/issue`, {
        method: "POST",
        body: {
          category,
          description: description.trim(),
        },
      });

      toast.success("Issue reported to platform dispatch. Our team has been alerted.");
      setDescription("");
      onClose();
    } catch {
      toast.error("Failed to submit issue report. Please try again or call operations on 0330 127 6009.");
    } finally {
      setIsSubmitting(false);
    }
  };

  return (
    <div
      role="dialog"
      aria-modal="true"
      aria-labelledby="report-issue-title"
      className="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-xs animate-in fade-in"
    >
      <div className="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-3xl max-w-lg w-full p-6 sm:p-8 shadow-2xl space-y-5">
        <div className="flex items-start justify-between gap-4">
          <div className="flex items-center gap-3">
            <div className="w-10 h-10 rounded-2xl bg-amber-50 dark:bg-amber-950/60 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0">
              <AlertTriangle className="w-5 h-5" />
            </div>
            <div>
              <h2 id="report-issue-title" className="text-base sm:text-lg font-bold text-slate-900 dark:text-white">
                Report an Issue
              </h2>
              <p className="text-xs text-slate-500 dark:text-slate-400">
                {jobReference ? `Job Ref: ${jobReference}` : `Job ID: #${jobId}`}
              </p>
            </div>
          </div>
          <button
            type="button"
            onClick={onClose}
            disabled={isSubmitting}
            className="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 p-1 rounded-full transition-colors"
          >
            <X className="w-5 h-5" />
          </button>
        </div>

        <form onSubmit={handleSubmit} className="space-y-4">
          <div className="space-y-1.5">
            <Label htmlFor="issueCategory" className="text-xs font-semibold text-slate-700 dark:text-slate-300">
              Issue Category
            </Label>
            <select
              id="issueCategory"
              value={category}
              onChange={(e) => setCategory(e.target.value)}
              disabled={isSubmitting}
              className="w-full h-11 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs sm:text-sm font-medium text-slate-900 dark:text-white focus:outline-hidden focus:ring-2 focus:ring-[#1c7d2e]"
            >
              {ISSUE_CATEGORIES.map((cat) => (
                <option key={cat} value={cat}>
                  {cat}
                </option>
              ))}
            </select>
          </div>

          <div className="space-y-1.5">
            <Label htmlFor="issueDescription" className="text-xs font-semibold text-slate-700 dark:text-slate-300">
              Details &amp; Notes
            </Label>
            <textarea
              id="issueDescription"
              rows={4}
              required
              placeholder="Describe what happened, any access difficulties, or reasons why work cannot proceed..."
              value={description}
              onChange={(e) => setDescription(e.target.value)}
              disabled={isSubmitting}
              className="w-full p-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs sm:text-sm text-slate-900 dark:text-white placeholder:text-slate-400 focus:outline-hidden focus:ring-2 focus:ring-[#1c7d2e] resize-none"
            />
          </div>

          <p className="text-[11px] text-slate-500 leading-relaxed">
            Submitting this report immediately alerts the MCS platform operations desk. A dispatcher may contact you or the customer.
          </p>

          <div className="flex items-center justify-end gap-3 pt-2">
            <Button
              type="button"
              variant="outline"
              onClick={onClose}
              disabled={isSubmitting}
              className="rounded-full px-5 h-10 text-xs font-semibold"
            >
              Cancel
            </Button>
            <Button
              type="submit"
              disabled={isSubmitting || !description.trim()}
              className="rounded-full bg-[#1c7d2e] hover:bg-[#166524] text-white px-6 h-10 text-xs font-semibold gap-2 shadow-xs"
            >
              {isSubmitting && <Loader2 className="w-3.5 h-3.5 animate-spin" />}
              <span>{isSubmitting ? "Submitting..." : "Submit Report"}</span>
            </Button>
          </div>
        </form>
      </div>
    </div>
  );
}

