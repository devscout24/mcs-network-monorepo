/**
 * @file src/components/dashboard/repair-quote/screen-08-book-work.tsx
 * @description Screen 08: Certified Engineer books the repair work matching Figma Flow 3 node 1366-202.
 */

"use client";

import React, { useState } from "react";
import {
  Calendar as CalendarIcon,
  Clock,
  UserCheck,
  CheckCircle2,
  ArrowRight,
  Info,
} from "lucide-react";
import type { RepairQuoteFullState } from "@/interface/repair-quote";

interface Screen08Props {
  state: RepairQuoteFullState;
  onConfirmBooking: (data: {
    mode: "same" | "later";
    date: string;
    engineer: string;
  }) => void;
}

export function Screen08BookWork({ state, onConfirmBooking }: Screen08Props) {
  const [mode, setMode] = useState<"same" | "later">(state.booking.mode || "later");
  const [selectedDate, setSelectedDate] = useState<string>(
    state.booking.date || "2026-10-22"
  );
  const [engineer, setEngineer] = useState(
    state.booking.assignedEngineer || state.assignedEngineer || "Tom Mitchell"
  );
  const [isSaved, setIsSaved] = useState(false);

  // 7-day diary slot presets
  const next7Days = [
    { day: "Mon 20 Oct", date: "2026-10-20", jobs: 3, max: 5 },
    { day: "Tue 21 Oct", date: "2026-10-21", jobs: 4, max: 5 },
    { day: "Wed 22 Oct", date: "2026-10-22", jobs: 2, max: 5 },
    { day: "Thu 23 Oct", date: "2026-10-23", jobs: 5, max: 5, isFull: true },
    { day: "Fri 24 Oct", date: "2026-10-24", jobs: 1, max: 5 },
    { day: "Sat 25 Oct", date: "2026-10-25", jobs: 2, max: 5 },
    { day: "Sun 26 Oct", date: "2026-10-26", jobs: 0, max: 5 },
  ];

  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    setIsSaved(true);
    onConfirmBooking({ mode, date: selectedDate, engineer });
  };

  return (
    <div className="w-full max-w-3xl mx-auto space-y-6">
      {/* Title & Status */}
      <div className="flex flex-wrap items-center justify-between gap-3 pb-3 border-b border-[#E2E8F0]">
        <div>
          <h1 className="text-xl sm:text-2xl font-extrabold text-[#0F172A] tracking-tight">
            Book the repair
          </h1>
          <p className="text-xs sm:text-sm text-[#64748B] mt-0.5">
            Quote paid. Agree a repair appointment with the customer, then reserve it in your working diary.
          </p>
        </div>

        <span className="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#DCFCE7] border border-[#86EFAC] text-xs font-extrabold text-[#15803D]">
          <CheckCircle2 className="w-4 h-4 text-[#15803D]" />
          <span>Paid & Ready to Schedule</span>
        </span>
      </div>

      <form onSubmit={handleSubmit} className="space-y-6">
        {/* Timing Mode Choice */}
        <div className="p-6 rounded-2xl bg-white border border-[#E2E8F0] shadow-xs space-y-4">
          <h2 className="text-base font-extrabold text-[#0F172A]">
            When will the repair take place?
          </h2>

          <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <button
              type="button"
              onClick={() => setMode("same")}
              className={`p-4 rounded-xl border text-left transition-all cursor-pointer ${
                mode === "same"
                  ? "bg-[#F0FDF4] border-[#15803D] ring-2 ring-[#15803D]/20 shadow-xs"
                  : "bg-white border-[#CBD5E1] hover:bg-slate-50"
              }`}
            >
              <span className="block text-sm font-extrabold text-[#0F172A]">
                Same visit
              </span>
              <span className="block text-xs text-[#64748B] mt-1 leading-relaxed">
                Execute the repair on the spot during the initial assessment visit (if parts are carried on van).
              </span>
            </button>

            <button
              type="button"
              onClick={() => setMode("later")}
              className={`p-4 rounded-xl border text-left transition-all cursor-pointer ${
                mode === "later"
                  ? "bg-[#F0FDF4] border-[#15803D] ring-2 ring-[#15803D]/20 shadow-xs"
                  : "bg-white border-[#CBD5E1] hover:bg-slate-50"
              }`}
            >
              <span className="block text-sm font-extrabold text-[#0F172A]">
                Return visit
              </span>
              <span className="block text-xs text-[#64748B] mt-1 leading-relaxed">
                Pick a designated day from your diary once supplier parts have arrived.
              </span>
            </button>
          </div>

          {/* 7-Day Diary Selector for Return Visit */}
          {mode === "later" && (
            <div className="pt-4 border-t border-[#F1F5F9] space-y-3">
              <label className="block text-xs font-bold text-[#0F172A]">
                Select diary slot (Maximum 5 jobs per day)
              </label>

              <div className="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-7 gap-2">
                {next7Days.map((item) => {
                  const isSelected = selectedDate === item.date;

                  return (
                    <button
                      key={item.date}
                      type="button"
                      disabled={item.isFull}
                      onClick={() => setSelectedDate(item.date)}
                      className={`p-3 rounded-xl border text-center transition-all cursor-pointer flex flex-col items-center justify-center gap-1 ${
                        item.isFull
                          ? "bg-[#F8FAFC] border-[#E2E8F0] text-slate-400 cursor-not-allowed opacity-60"
                          : isSelected
                          ? "bg-[#15803D] border-[#15803D] text-white shadow-xs"
                          : "bg-white border-[#CBD5E1] text-[#0F172A] hover:bg-slate-50"
                      }`}
                    >
                      <span className="text-xs font-bold block leading-tight">
                        {item.day}
                      </span>
                      <span
                        className={`text-[10px] font-semibold block ${
                          isSelected ? "text-white/80" : "text-[#64748B]"
                        }`}
                      >
                        {item.isFull ? "Full" : `${item.jobs} of ${item.max}`}
                      </span>
                    </button>
                  );
                })}
              </div>
            </div>
          )}
        </div>

        {/* Engineer Allocation Card */}
        <div className="p-6 rounded-2xl bg-white border border-[#E2E8F0] shadow-xs space-y-3">
          <div className="flex flex-wrap items-center justify-between gap-3">
            <div>
              <h2 className="text-base font-extrabold text-[#0F172A] flex items-center gap-2">
                <UserCheck className="w-4 h-4 text-[#15803D]" />
                <span>Assigned certified engineer: {engineer}</span>
              </h2>
              <p className="text-xs text-[#64748B] mt-0.5">
                Standard policy assigns the same engineer who diagnosed the fault.
              </p>
            </div>

            <button
              type="button"
              onClick={() =>
                setEngineer(
                  engineer === "Tom Mitchell" ? "Priya Shah" : "Tom Mitchell"
                )
              }
              className="px-3 py-1.5 rounded-lg border border-[#CBD5E1] bg-white hover:bg-slate-50 text-xs font-bold text-[#0F172A] transition-colors cursor-pointer"
            >
              {engineer === "Tom Mitchell"
                ? "MCS: Reallocate to Priya Shah"
                : "MCS: Return to Tom Mitchell"}
            </button>
          </div>
        </div>

        {/* Bottom CTA */}
        <div className="flex flex-col sm:flex-row items-center justify-between gap-4">
          <p className="text-xs text-[#64748B]">
            Adding to diary reserves the travel buffer and alerts the customer automatically.
          </p>

          <button
            type="submit"
            className="w-full sm:w-auto px-8 h-12 rounded-xl bg-[#15803D] hover:bg-[#166534] active:bg-[#14532D] text-white font-extrabold text-sm shadow-xs transition-colors inline-flex items-center justify-center gap-2 cursor-pointer"
          >
            <span>{isSaved ? "Diary updated — Proceed to work" : "Add to my diary & confirm"}</span>
            <ArrowRight className="w-4 h-4" />
          </button>
        </div>
      </form>
    </div>
  );
}
