/**
 * @file src/app/dashboard/jobs/[id]/book-repair/page.tsx
 * @description Dedicated route for Figma Frame R2 Book the repair (engineer) [Step 27 in story].
 * Allows engineer to pick scheduled appointment date (with max 5 jobs/day capacity indicator) and time frame.
 */

"use client";

import React, { useState, useEffect, use } from "react";
import Link from "next/link";
import { useRouter } from "next/navigation";
import {
  ArrowLeft,
  Calendar,
  Clock,
  CheckCircle2,
  AlertCircle,
  Loader2,
  CalendarDays,
} from "lucide-react";
import { toast } from "sonner";
import { DashboardShell } from "@/components/dashboard/dashboard-shell";
import { useEngineerAuth } from "@/context/engineer-auth-context";
import { MOCK_ENGINEER_PROFILE } from "@/constants/dashboard";
import { repairQuoteService } from "@/lib/api/services/repair-quote.service";

interface BookRepairPageProps {
  params: Promise<{ id: string }>;
}

export default function BookRepairPage({ params }: BookRepairPageProps) {
  const router = useRouter();
  const resolvedParams = use(params);
  const jobId = resolvedParams.id;
  const { profile: authProfile } = useEngineerAuth();
  const currentProfile = authProfile || MOCK_ENGINEER_PROFILE;

  const [isLoading, setIsLoading] = useState(true);
  const [isSaving, setIsSaving] = useState(false);
  const [customerName, setCustomerName] = useState("Customer");
  const [vehicleTitle, setVehicleTitle] = useState("Swift Bolero 684");
  const [quoteRef, setQuoteRef] = useState("Q-1");
  const [earnings, setEarnings] = useState(156.20);

  // 7-day selection starting from tomorrow
  const [selectedDate, setSelectedDate] = useState<string>("");
  const [timeSlot, setTimeSlot] = useState<"morning" | "afternoon">("morning");
  const [notes, setNotes] = useState<string>("");

  // Generate next 7 days for booking calendar
  const days = Array.from({ length: 7 }, (_, i) => {
    const d = new Date();
    d.setDate(d.getDate() + i + 1); // Starting tomorrow
    const iso = d.toISOString().split("T")[0];
    const isWeekend = d.getDay() === 0 || d.getDay() === 6;
    // Simulated capacity: max 5 jobs a day
    const jobCount = isWeekend ? 5 : (i % 3) + 1;
    const isFull = jobCount >= 5;

    return {
      date: iso,
      dayName: d.toLocaleDateString("en-GB", { weekday: "short" }),
      dayNum: d.getDate(),
      month: d.toLocaleDateString("en-GB", { month: "short" }),
      jobCount,
      isFull,
    };
  });

  useEffect(() => {
    // Select first available non-full day by default
    const firstAvailable = days.find((d) => !d.isFull);
    if (firstAvailable) {
      setSelectedDate(firstAvailable.date);
    }

    let mounted = true;
    async function loadJob() {
      try {
        const data = await repairQuoteService.getJobRepairQuote(jobId);
        if (!mounted) return;
        setCustomerName(data.customer?.name || "Customer");
        if (data.vehicle) {
          setVehicleTitle(`${data.vehicle.make || ""} ${data.vehicle.model || ""}`.trim() || "Leisure Vehicle");
        }
        if (data.latest_quote) {
          setQuoteRef(data.latest_quote.quote_reference);
          setEarnings(Number(data.latest_quote.engineer_earnings || 156.20));
        }
      } catch (err) {
        console.warn("Could not load job:", err);
      } finally {
        if (mounted) setIsLoading(false);
      }
    }

    loadJob();
    return () => {
      mounted = false;
    };
  }, [jobId]);

  const handleBookRepair = async () => {
    if (!selectedDate) {
      toast.error("Please select a date for the repair.");
      return;
    }

    try {
      setIsSaving(true);
      await repairQuoteService.bookRepair(jobId, {
        scheduled_date: selectedDate,
        time_slot: timeSlot,
        notes,
      });

      toast.success(`Repair booked for ${selectedDate} (${timeSlot === "morning" ? "Morning" : "Afternoon"})! Email sent to ${customerName}.`);
      router.push(`/dashboard/jobs/${jobId}`);
    } catch (err: unknown) {
      const msg = err instanceof Error ? err.message : "Failed to book repair";
      toast.error(msg);
    } finally {
      setIsSaving(false);
    }
  };

  if (isLoading) {
    return (
      <DashboardShell title="Book the repair" profile={currentProfile} activeRoute="/dashboard/jobs">
        <div className="py-20 flex flex-col items-center justify-center gap-3">
          <Loader2 className="w-8 h-8 animate-spin text-[#1c7d2e]" />
          <p className="text-xs font-semibold uppercase tracking-wider text-slate-400">Loading booking calendar...</p>
        </div>
      </DashboardShell>
    );
  }

  return (
    <DashboardShell
      title={`Repair quote: ${vehicleTitle}`}
      profile={currentProfile}
      activeRoute="/dashboard/jobs"
    >
      <div className="max-w-3xl space-y-6">
        {/* Breadcrumb & Header matching Figma Frame R2 */}
        <div>
          <div className="flex items-center gap-2 text-xs font-medium text-[#64748B] mb-2">
            <Link href="/dashboard/jobs" className="hover:text-[#0F172A]">
              My Jobs
            </Link>
            <span>/</span>
            <span>Repair quote</span>
          </div>
          <div className="flex items-center justify-between pb-3 border-b border-[#E2E8F0]">
            <div>
              <h1 className="text-xl sm:text-2xl font-black text-[#0F172A]">
                Repair quote: {vehicleTitle}
              </h1>
              <p className="text-xs text-[#64748B] mt-1">
                {customerName} • Job #{jobId} • Quote {quoteRef}
              </p>
            </div>
            <span className="px-3.5 py-1 rounded-full text-xs font-bold bg-[#DCFCE7] text-[#166534] border border-[#86EFAC]">
              Paid
            </span>
          </div>
        </div>

        {/* Title and Instruction Card matching Figma Frame R2 */}
        <div className="p-5 sm:p-6 rounded-2xl bg-white border border-[#E2E8F0] shadow-xs">
          <h2 className="text-lg font-bold text-[#0F172A]">
            Book the repair
          </h2>
          <p className="text-xs sm:text-sm text-[#64748B] mt-1 leading-relaxed">
            Paid. Choose the date and the time frame for the repair. The customer is told by email.
          </p>
        </div>

        {/* 7-Day Capacity Picker */}
        <div className="p-5 rounded-2xl bg-white border border-[#E2E8F0] shadow-xs space-y-4">
          <h4 className="text-xs font-bold uppercase tracking-wider text-[#64748B]">
            Select Date (Capacity Indicator)
          </h4>

          <div className="grid grid-cols-2 sm:grid-cols-4 md:grid-cols-7 gap-2.5">
            {days.map((day) => {
              const isSelected = selectedDate === day.date;
              return (
                <button
                  key={day.date}
                  type="button"
                  disabled={day.isFull}
                  onClick={() => setSelectedDate(day.date)}
                  className={`p-3 rounded-xl border text-center transition-all cursor-pointer flex flex-col items-center justify-between min-h-[96px] ${
                    isSelected
                      ? "bg-[#1c7d2e] text-white border-[#1c7d2e] shadow-xs"
                      : day.isFull
                      ? "bg-slate-100 text-slate-400 border-slate-200 cursor-not-allowed opacity-60"
                      : "bg-[#F8FAFC] hover:bg-slate-100 text-[#0F172A] border-[#E2E8F0]"
                  }`}
                >
                  <span className={`text-[10px] font-bold uppercase ${isSelected ? "text-white/80" : "text-[#64748B]"}`}>
                    {day.dayName}
                  </span>
                  <span className="text-lg font-bold">{day.dayNum}</span>
                  <span className={`text-[10px] font-semibold px-2 py-0.5 rounded-full ${
                    isSelected
                      ? "bg-white/20 text-white"
                      : day.isFull
                      ? "bg-red-100 text-red-700"
                      : "bg-emerald-100 text-emerald-800"
                  }`}>
                    {day.isFull ? "Full" : `${day.jobCount} of 5`}
                  </span>
                </button>
              );
            })}
          </div>
        </div>

        {/* Time Slot Picker */}
        <div className="p-5 rounded-2xl bg-white border border-[#E2E8F0] shadow-xs space-y-4">
          <h4 className="text-xs font-bold uppercase tracking-wider text-[#64748B]">
            Select Time Frame
          </h4>

          <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <button
              type="button"
              onClick={() => setTimeSlot("morning")}
              className={`p-4 rounded-xl border text-left flex items-start gap-3 cursor-pointer transition-all ${
                timeSlot === "morning"
                  ? "bg-[#F0FDF4] border-[#16A34A] ring-1 ring-[#16A34A]"
                  : "bg-[#F8FAFC] border-[#E2E8F0] hover:bg-slate-100"
              }`}
            >
              <Clock className={`w-5 h-5 mt-0.5 ${timeSlot === "morning" ? "text-[#16A34A]" : "text-[#64748B]"}`} />
              <div>
                <p className="text-sm font-bold text-[#0F172A]">Morning Window</p>
                <p className="text-xs text-[#64748B] mt-0.5">8:00 AM – 12:00 PM</p>
              </div>
            </button>

            <button
              type="button"
              onClick={() => setTimeSlot("afternoon")}
              className={`p-4 rounded-xl border text-left flex items-start gap-3 cursor-pointer transition-all ${
                timeSlot === "afternoon"
                  ? "bg-[#F0FDF4] border-[#16A34A] ring-1 ring-[#16A34A]"
                  : "bg-[#F8FAFC] border-[#E2E8F0] hover:bg-slate-100"
              }`}
            >
              <Clock className={`w-5 h-5 mt-0.5 ${timeSlot === "afternoon" ? "text-[#16A34A]" : "text-[#64748B]"}`} />
              <div>
                <p className="text-sm font-bold text-[#0F172A]">Afternoon Window</p>
                <p className="text-xs text-[#64748B] mt-0.5">12:00 PM – 4:00 PM</p>
              </div>
            </button>
          </div>
        </div>

        {/* Selected Diary Banner matching Figma Frame R2 */}
        {selectedDate && (
          <div className="p-4 rounded-xl bg-[#F0FDF4] border border-[#86EFAC] flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div className="flex items-center gap-3">
              <CalendarDays className="w-5 h-5 text-[#16A34A]" />
              <p className="text-xs font-bold text-[#166534]">
                In your diary: {new Date(selectedDate).toLocaleDateString("en-GB", { weekday: "short", day: "numeric", month: "short", year: "numeric" })}, {timeSlot === "morning" ? "8:00 AM to 12:00 PM" : "12:00 PM to 4:00 PM"}.
              </p>
            </div>
            <span className="text-xs font-bold text-[#16A34A]">
              Earnings held: £{earnings.toFixed(2)}
            </span>
          </div>
        )}

        {/* Action Button & Engineer Indicator matching Figma Frame R2 */}
        <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pt-2">
          <p className="text-xs text-[#64748B]">
            Engineer on this job: <strong className="text-[#0F172A]">{currentProfile.name}</strong>
          </p>
          <div className="flex items-center gap-3 justify-end">
            <Link
              href={`/dashboard/jobs/${jobId}`}
              className="px-5 py-2.5 rounded-xl border border-slate-200 text-xs font-bold text-slate-700 hover:bg-slate-50 transition-colors"
            >
              Back
            </Link>
            <button
              type="button"
              onClick={handleBookRepair}
              disabled={isSaving || !selectedDate}
              className="inline-flex items-center gap-2 py-3 px-8 rounded-xl bg-[#1c7d2e] hover:bg-[#15511f] text-white text-sm font-bold transition-all shadow-xs cursor-pointer disabled:opacity-60"
            >
              {isSaving ? <Loader2 className="w-4 h-4 animate-spin" /> : <Calendar className="w-4 h-4" />}
              <span>Add to my diary</span>
            </button>
          </div>
        </div>
      </div>
    </DashboardShell>
  );
}

