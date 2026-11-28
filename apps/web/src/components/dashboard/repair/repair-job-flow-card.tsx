/**
 * @file src/components/dashboard/repair/repair-job-flow-card.tsx
 * @description Dedicated card implementing Figma Frame R0 Repair job details (engineer) [node-id=1551-4834].
 * Manages dynamic action states: Make a quote -> Quote sent -> Declined (v2) -> Paid (Book) -> Proof -> Sign-off.
 */

"use client";

import React from "react";
import Link from "next/link";
import {
  Wrench,
  AlertTriangle,
  CheckCircle2,
  Calendar,
  Clock,
  ArrowRight,
  FileText,
  DollarSign,
  ShieldCheck,
} from "lucide-react";
import type { EngineerJob } from "@/interface/dashboard";

interface RepairJobFlowCardProps {
  job: EngineerJob;
}

export function RepairJobFlowCard({ job }: RepairJobFlowCardProps) {
  const quote = job.latestRepairQuote;
  const appointment = job.repairAppointment;
  const proof = job.repairProof;
  const phase = job.repairPhase || job.status;

  return (
    <div className="space-y-4 my-4">
      {/* 1. What the customer reported card */}
      <div className="p-5 rounded-2xl bg-white border border-[#E2E8F0] shadow-xs">
        <div className="flex items-center justify-between pb-3 border-b border-[#F1F5F9]">
          <h4 className="text-xs font-bold uppercase tracking-wider text-[#64748B]">
            What the customer reported
          </h4>
          <span className="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold bg-[#E6F4EA] text-[#137333] border border-[#CEEAD6]">
            Call-out paid: £75.00
          </span>
        </div>
        <div className="pt-3">
          <p className="text-sm font-semibold text-[#0F172A] leading-relaxed">
            {job.notes || "Water pump runs, but no water comes out of the taps. Suspected faulty pressure switch or pump diaphragm failure."}
          </p>
          <p className="text-xs text-[#64748B] mt-2">
            The £75.00 call-out charge covers diagnostic inspection and is not deducted from the repair quote.
          </p>
        </div>
      </div>

      {/* 2. Dynamic Repair Action State Card */}
      {phase === "quote_declined" ? (
        /* State: Quote Declined (Figma frame JD quote declined) */
        <div className="p-5 rounded-2xl bg-[#FEF2F2] border border-[#FCA5A5] shadow-xs">
          <div className="flex items-start gap-3">
            <div className="w-10 h-10 rounded-xl bg-[#DC2626] text-white flex items-center justify-center shrink-0">
              <AlertTriangle className="w-5 h-5" />
            </div>
            <div className="flex-1">
              <div className="flex items-center justify-between">
                <h4 className="text-sm font-bold text-[#991B1B]">
                  Quote {quote?.quote_reference || "Q-1"} was declined
                </h4>
                <span className="text-xs font-bold px-2.5 py-0.5 rounded-full bg-[#FEE2E2] text-[#991B1B] border border-[#F87171]">
                  Declined
                </span>
              </div>
              {quote?.customer_declined_reason && (
                <div className="mt-2 p-3 bg-white/80 rounded-xl border border-[#FCA5A5]/40">
                  <p className="text-xs font-medium text-[#7F1D1D] italic">
                    &ldquo;{quote.customer_declined_reason}&rdquo;
                  </p>
                </div>
              )}
              <div className="mt-3 text-xs text-[#991B1B] space-y-1">
                <p>• Talk to the customer if you need to clarify requirements.</p>
                <p>• Adjust the parts, delivery or labour hours.</p>
                <p>• Send again as Version 2 (the customer must accept again).</p>
              </div>
              <div className="mt-4 flex justify-end">
                <Link
                  href={`/dashboard/jobs/${job.id}/repair-quote`}
                  className="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-[#DC2626] hover:bg-[#B91C1C] text-white text-xs font-bold transition-all shadow-xs"
                >
                  <span>Edit as version 2</span>
                  <ArrowRight className="w-4 h-4" />
                </Link>
              </div>
            </div>
          </div>
        </div>
      ) : phase === "quote_sent" ? (
        /* State: Quote Sent (Figma frame S1 My Jobs: quote sent) */
        <div className="p-5 rounded-2xl bg-[#EFF6FF] border border-[#93C5FD] shadow-xs">
          <div className="flex items-start gap-3">
            <div className="w-10 h-10 rounded-xl bg-[#2563EB] text-white flex items-center justify-center shrink-0">
              <FileText className="w-5 h-5" />
            </div>
            <div className="flex-1">
              <div className="flex items-center justify-between">
                <h4 className="text-sm font-bold text-[#1E40AF]">
                  Quote {quote?.quote_reference || "Q-1"} is with the customer
                </h4>
                <span className="text-xs font-bold px-2.5 py-0.5 rounded-full bg-[#DBEAFE] text-[#1E40AF] border border-[#93C5FD]">
                  Quote Sent
                </span>
              </div>
              <p className="text-xs text-[#3B82F6] mt-1">
                Total: £{Number(quote?.total_amount || 0).toFixed(2)} (inc. VAT). Waiting for customer to accept and pay online.
              </p>
              <div className="mt-4 flex justify-end gap-2">
                <Link
                  href={`/dashboard/jobs/${job.id}/repair-quote`}
                  className="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-white border border-[#93C5FD] text-[#1E40AF] text-xs font-bold hover:bg-blue-50 transition-all"
                >
                  <span>Review Sent Quote</span>
                </Link>
              </div>
            </div>
          </div>
        </div>
      ) : phase === "quote_paid" ? (
        /* State: Quote Paid (Figma frame S4 Repair job details: quote paid) */
        <div className="p-5 sm:p-6 rounded-2xl bg-[#F0FDF4] border border-[#86EFAC] shadow-xs">
          <div className="flex items-start gap-3.5">
            <div className="w-10 h-10 rounded-xl bg-[#16A34A] text-white flex items-center justify-center shrink-0 mt-0.5">
              <CheckCircle2 className="w-5 h-5" />
            </div>
            <div className="flex-1">
              <div className="flex items-center justify-between gap-2 flex-wrap">
                <h4 className="text-base font-extrabold text-[#166534]">
                  Quote paid, ready to book
                </h4>
                <span className="text-xs font-bold px-3 py-1 rounded-full bg-[#DCFCE7] text-[#166534] border border-[#86EFAC]">
                  Quote paid
                </span>
              </div>
              <p className="text-xs sm:text-sm text-[#15803D] mt-1.5 leading-relaxed">
                {job.customerName} accepted quote {quote?.quote_reference || "Q-1"} and paid £{Number(quote?.total_amount || job.price || 0).toFixed(2)}. Your earnings on this job: £{Number(quote?.engineer_earnings || 156.20).toFixed(2)}, held in your job pot until MCS Network signs the job off.
              </p>
              <div className="mt-4 p-4 rounded-xl bg-white/70 border border-[#86EFAC]/50 text-xs text-[#166534] space-y-2">
                <p className="font-semibold text-[#14532D]">1. Choose a date and a time frame for the repair</p>
                <p className="font-semibold text-[#14532D]">2. The customer is told by email and the repair goes in your diary</p>
                <p className="font-semibold text-[#14532D]">3. Do the repair and upload proof</p>
              </div>
              <div className="mt-5 flex justify-end">
                <Link
                  href={`/dashboard/jobs/${job.id}/book-repair`}
                  className="inline-flex items-center gap-2 px-6 py-3 rounded-xl bg-[#16A34A] hover:bg-[#15803D] text-white text-xs font-bold transition-all shadow-xs cursor-pointer"
                >
                  <span>Book the repair</span>
                  <ArrowRight className="w-4 h-4" />
                </Link>
              </div>
            </div>
          </div>
        </div>
      ) : phase === "repair_booked" ? (
        /* State: Repair Booked in Diary (Figma Frame R2/S4 completion) */
        <div className="p-5 sm:p-6 rounded-2xl bg-[#F0FDF4] border border-[#86EFAC] shadow-xs">
          <div className="flex items-start gap-3.5">
            <div className="w-10 h-10 rounded-xl bg-[#16A34A] text-white flex items-center justify-center shrink-0 mt-0.5">
              <Calendar className="w-5 h-5" />
            </div>
            <div className="flex-1">
              <div className="flex items-center justify-between gap-2 flex-wrap">
                <h4 className="text-base font-extrabold text-[#166534]">
                  Repair Booked in Your Diary
                </h4>
                <span className="text-xs font-bold px-3 py-1 rounded-full bg-[#DCFCE7] text-[#166534] border border-[#86EFAC]">
                  Booked
                </span>
              </div>
              <p className="text-xs sm:text-sm text-[#15803D] mt-1.5 font-medium">
                Appointment: {appointment?.scheduled_date ? new Date(appointment.scheduled_date).toLocaleDateString("en-GB", { weekday: "short", day: "numeric", month: "short", year: "numeric" }) : "Scheduled Date"} ({appointment?.time_slot === "afternoon" ? "12:00 PM – 4:00 PM" : "8:00 AM – 12:00 PM"}).
              </p>
              <div className="mt-4 p-4 rounded-xl bg-white/70 border border-[#86EFAC]/50 text-xs text-[#166534] space-y-1.5">
                <p className="font-semibold text-[#14532D]">• Parts have been ordered by MCS Network from the central account.</p>
                <p className="font-semibold text-[#14532D]">• On the booked date, visit the customer to install parts and verify operation.</p>
                <p className="font-semibold text-[#14532D]">• Your earnings: £{Number(quote?.engineer_earnings || 156.20).toFixed(2)}, held in your job pot until signed off.</p>
              </div>
              <div className="mt-5 flex justify-end">
                <Link
                  href={`/dashboard/jobs/${job.id}/repair-proof`}
                  className="inline-flex items-center gap-2 px-6 py-3 rounded-xl bg-[#16A34A] hover:bg-[#15803D] text-white text-xs font-bold transition-all shadow-xs cursor-pointer"
                >
                  <span>Repair done: submit proof</span>
                  <ArrowRight className="w-4 h-4" />
                </Link>
              </div>
            </div>
          </div>
        </div>
      ) : phase === "awaiting_mcs_signoff" ? (
        /* State: Submitted for MCS Check */
        <div className="p-5 sm:p-6 rounded-2xl bg-[#FFFBEB] border border-[#FCD34D] shadow-xs">
          <div className="flex items-start gap-3.5">
            <div className="w-10 h-10 rounded-xl bg-[#D97706] text-white flex items-center justify-center shrink-0 mt-0.5">
              <Clock className="w-5 h-5" />
            </div>
            <div className="flex-1">
              <div className="flex items-center justify-between gap-2 flex-wrap">
                <h4 className="text-base font-bold text-[#92400E]">
                  Repair Done — Submitted for MCS Check
                </h4>
                <span className="text-xs font-bold px-3 py-1 rounded-full bg-[#FEF3C7] text-[#92400E] border border-[#FCD34D]">
                  MCS check
                </span>
              </div>
              <p className="text-xs sm:text-sm text-[#B45309] mt-1.5 leading-relaxed">
                Video and photo proof submitted. A senior MCS engineer is reviewing the evidence. Your earnings (£{Number(quote?.engineer_earnings || 156.20).toFixed(2)}) will be released to your available balance upon sign-off.
              </p>
            </div>
          </div>
        </div>
      ) : phase === "completed" || phase === "signed_off" ? (
        /* State: Completed */
        <div className="p-5 rounded-2xl bg-[#F0FDF4] border border-[#86EFAC] shadow-xs">
          <div className="flex items-start gap-3">
            <div className="w-10 h-10 rounded-xl bg-[#16A34A] text-white flex items-center justify-center shrink-0">
              <ShieldCheck className="w-5 h-5" />
            </div>
            <div className="flex-1">
              <h4 className="text-sm font-bold text-[#166534]">
                Repair Verified & Signed Off
              </h4>
              <p className="text-xs text-[#15803D] mt-1">
                Job complete. Funds (£{Number(quote?.engineer_earnings || 0).toFixed(2)}) released to your earnings ledger. Customer review invitation sent.
              </p>
            </div>
          </div>
        </div>
      ) : (
        /* Default Initial State: Make a quote (Figma Frame R0) */
        <div className="p-5 rounded-2xl bg-[#F8FAFC] border border-[#E2E8F0] shadow-xs">
          <div className="flex items-start gap-3">
            <div className="w-10 h-10 rounded-xl bg-[#1c7d2e] text-white flex items-center justify-center shrink-0">
              <Wrench className="w-5 h-5" />
            </div>
            <div className="flex-1">
              <h4 className="text-sm font-bold text-[#0F172A]">
                Repair Quote
              </h4>
              <p className="text-xs text-[#64748B] mt-1">
                Inspect the vehicle fault on site with the customer, then build your itemized repair quote.
              </p>
              <div className="mt-3 text-xs text-[#475569] space-y-1">
                <p>1. Look at the fault with the customer.</p>
                <p>2. Add the parts, delivery and labour.</p>
                <p>3. Send the quote to the customer by email.</p>
              </div>
              <div className="mt-4 flex justify-end">
                <Link
                  href={`/dashboard/jobs/${job.id}/repair-quote`}
                  className="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-[#1c7d2e] hover:bg-[#15511f] text-white text-xs font-bold transition-all shadow-xs"
                >
                  <span>Make a quote</span>
                  <ArrowRight className="w-4 h-4" />
                </Link>
              </div>
            </div>
          </div>
        </div>
      )}
    </div>
  );
}

