/**
 * @file src/components/dashboard/repair-quote/repair-quote-flow-container.tsx
 * @description Master interactive container for Figma Flow 3: Repair Quote (9 screens).
 * Allows navigating through all 9 screens with live state transitions, calculations, and exact Figma theming.
 */

"use client";

import React, { useState } from "react";
import { toast } from "sonner";
import {
  Wrench,
  Check,
  RotateCcw,
  Sparkles,
  ArrowRight,
  ArrowLeft,
} from "lucide-react";
import { Screen01CustomerRequest } from "./screen-01-customer-request";
import { Screen02RequestReceived } from "./screen-02-request-received";
import { Screen03QuoteBuilder } from "./screen-03-quote-builder";
import { Screen04CustomerEmail } from "./screen-04-customer-email";
import { Screen05CustomerAccept } from "./screen-05-customer-accept";
import { Screen06McsPartsEmail } from "./screen-06-mcs-parts-email";
import { Screen07CustomerInvoice } from "./screen-07-customer-invoice";
import { Screen08BookWork } from "./screen-08-book-work";
import { Screen09RepairProof } from "./screen-09-repair-proof";
import { INITIAL_REPAIR_QUOTE_STATE } from "@/constants/repair-quote";
import type {
  RepairQuoteFullState,
  RepairPartLine,
  RepairDeliveryLine,
  RepairLabourLine,
} from "@/interface/repair-quote";

export const FLOW_3_SCREENS = [
  { num: 1, title: "01 Customer request", role: "Customer Web" },
  { num: 2, title: "02 Request received", role: "Customer Web" },
  { num: 3, title: "03 Quote builder", role: "Engineer Dashboard" },
  { num: 4, title: "04 Quote email", role: "Email Preview" },
  { num: 5, title: "05 Customer accept", role: "Customer Web" },
  { num: 6, title: "06 Parts email", role: "Email to MCS" },
  { num: 7, title: "07 Invoice", role: "Customer Web" },
  { num: 8, title: "08 Book work", role: "Engineer Dashboard" },
  { num: 9, title: "09 Repair done", role: "Engineer Dashboard" },
];

export function RepairQuoteFlowContainer() {
  const [currentScreen, setCurrentScreen] = useState<number>(3); // Default to Screen 03 (Engineer Quote Builder)
  const [state, setState] = useState<RepairQuoteFullState>(INITIAL_REPAIR_QUOTE_STATE);

  // Transitions
  const handlePayCallout = (data: { postcode: string; fault: string }) => {
    setState((prev) => ({
      ...prev,
      postcode: data.postcode,
      faultDescription: data.fault,
      calloutPaid: true,
      calloutPaidAt: new Date().toISOString(),
    }));
    toast.success("Call-out charge authorized! Proceeding to confirmation.");
    setCurrentScreen(2);
  };

  const handleSendQuote = (data: {
    parts: RepairPartLine[];
    delivery: RepairDeliveryLine[];
    labour: RepairLabourLine[];
  }) => {
    setState((prev) => ({
      ...prev,
      parts: data.parts,
      delivery: data.delivery,
      labour: data.labour,
      quoteSent: true,
      status: "Sent",
      quoteSentAt: new Date().toISOString(),
    }));
    toast.success("Quote sent to customer! Previewing customer email notification.");
    setCurrentScreen(4);
  };

  const handleAcceptAndPay = (signedName: string) => {
    setState((prev) => ({
      ...prev,
      signedName,
      termsAccepted: true,
      quotePaid: true,
      status: "Paid",
      quotePaidAt: new Date().toISOString(),
    }));
    toast.success("Quote accepted & paid! Parts order email generated for MCS.");
    setCurrentScreen(6);
  };

  const handleDeclineQuote = (reason: string) => {
    setState((prev) => ({
      ...prev,
      status: "Declined",
      declinedReason: reason,
    }));
    toast.info("Quote marked as declined.");
  };

  const handleConfirmBooking = (data: {
    mode: "same" | "later";
    date: string;
    engineer: string;
  }) => {
    setState((prev) => ({
      ...prev,
      booking: {
        ...prev.booking,
        mode: data.mode,
        date: data.date,
        assignedEngineer: data.engineer,
        confirmedAt: new Date().toISOString(),
      },
      status: "Booked",
    }));
    toast.success("Repair appointment locked in diary! Proceeding to job execution.");
    setCurrentScreen(9);
  };

  const handleSubmitProof = (data: {
    videoUploaded: boolean;
    videoFileName?: string;
    photosCount: number;
    customerConfirmed: boolean;
    notes: string;
  }) => {
    setState((prev) => ({
      ...prev,
      proof: {
        ...data,
        submittedAt: new Date().toISOString(),
      },
      status: "Awaiting_MCS_Check",
    }));
    toast.success("Repair proof submitted! Senior MCS check pending.");
  };

  const handleReset = () => {
    setState(INITIAL_REPAIR_QUOTE_STATE);
    setCurrentScreen(3);
    toast.info("Reset to clean initial quote demo state.");
  };

  return (
    <div className="w-full space-y-6">
      {/* Top Flow Selector Bar */}
      <div className="p-4 sm:p-5 rounded-2xl bg-white border border-[#E2E8F0] shadow-xs space-y-3">
        <div className="flex flex-wrap items-center justify-between gap-3">
          <div className="flex items-center gap-2">
            <span className="w-7 h-7 rounded-lg bg-[#15803D] text-white flex items-center justify-center font-extrabold text-xs">
              RQ
            </span>
            <span className="text-sm font-extrabold text-[#0F172A]">
              Repair Quote Builder
            </span>
          </div>

          <div className="flex items-center gap-2">
            <button
              type="button"
              onClick={handleReset}
              className="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-[#CBD5E1] bg-white hover:bg-slate-50 text-xs font-bold text-[#64748B] transition-colors cursor-pointer"
            >
              <RotateCcw className="w-3.5 h-3.5" />
              <span>Reset State</span>
            </button>
          </div>
        </div>

        {/* 9-Screen Interactive Tabs */}
        <div className="flex items-center gap-1.5 overflow-x-auto pb-1 scrollbar-none">
          {FLOW_3_SCREENS.map((sc) => {
            const isActive = currentScreen === sc.num;

            return (
              <button
                key={sc.num}
                type="button"
                onClick={() => setCurrentScreen(sc.num)}
                className={`px-3 py-1.5 rounded-xl text-xs font-bold transition-all shrink-0 cursor-pointer flex items-center gap-1.5 border ${
                  isActive
                    ? "bg-[#0F172A] border-[#0F172A] text-white shadow-xs"
                    : "bg-[#F8FAFC] border-[#E2E8F0] text-[#64748B] hover:text-[#0F172A] hover:bg-slate-100"
                }`}
              >
                <span>{sc.title}</span>
                <span
                  className={`text-[10px] px-1.5 py-0.2 rounded-md ${
                    isActive ? "bg-white/20 text-white" : "bg-slate-200 text-[#475569]"
                  }`}
                >
                  {sc.role}
                </span>
              </button>
            );
          })}
        </div>
      </div>

      {/* Screen Render Switcher */}
      <div className="min-h-[500px]">
        {currentScreen === 1 && (
          <Screen01CustomerRequest
            state={state}
            onPayCallout={handlePayCallout}
            onJumpToScreen={setCurrentScreen}
          />
        )}

        {currentScreen === 2 && (
          <Screen02RequestReceived
            state={state}
            onProceedToEngineer={() => setCurrentScreen(3)}
          />
        )}

        {currentScreen === 3 && (
          <Screen03QuoteBuilder
            state={state}
            onSendQuote={handleSendQuote}
          />
        )}

        {currentScreen === 4 && (
          <Screen04CustomerEmail
            state={state}
            onOpenQuote={() => setCurrentScreen(5)}
          />
        )}

        {currentScreen === 5 && (
          <Screen05CustomerAccept
            state={state}
            onAcceptAndPay={handleAcceptAndPay}
            onDecline={handleDeclineQuote}
          />
        )}

        {currentScreen === 6 && (
          <Screen06McsPartsEmail
            state={state}
            onProceedToInvoice={() => setCurrentScreen(7)}
          />
        )}

        {currentScreen === 7 && (
          <Screen07CustomerInvoice
            state={state}
            onProceedToBookWork={() => setCurrentScreen(8)}
          />
        )}

        {currentScreen === 8 && (
          <Screen08BookWork
            state={state}
            onConfirmBooking={handleConfirmBooking}
          />
        )}

        {currentScreen === 9 && (
          <Screen09RepairProof
            state={state}
            onSubmitForMcsCheck={handleSubmitProof}
            onRestartDemo={() => setCurrentScreen(1)}
          />
        )}
      </div>

      {/* Bottom Screen Navigation Bar */}
      <div className="flex items-center justify-between pt-4 border-t border-[#E2E8F0]">
        <button
          type="button"
          disabled={currentScreen <= 1}
          onClick={() => setCurrentScreen((prev) => Math.max(1, prev - 1))}
          className="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl border border-[#CBD5E1] bg-white hover:bg-slate-50 text-xs font-bold text-[#0F172A] disabled:opacity-40 transition-colors cursor-pointer"
        >
          <ArrowLeft className="w-3.5 h-3.5" />
          <span>Previous screen</span>
        </button>

        <span className="text-xs font-semibold text-[#64748B]">
          Screen {currentScreen} of 9 · {FLOW_3_SCREENS[currentScreen - 1]?.title}
        </span>

        <button
          type="button"
          disabled={currentScreen >= 9}
          onClick={() => setCurrentScreen((prev) => Math.min(9, prev + 1))}
          className="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl border border-[#CBD5E1] bg-white hover:bg-slate-50 text-xs font-bold text-[#0F172A] disabled:opacity-40 transition-colors cursor-pointer"
        >
          <span>Next screen</span>
          <ArrowRight className="w-3.5 h-3.5" />
        </button>
      </div>
    </div>
  );
}
