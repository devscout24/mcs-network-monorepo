/**
 * @file src/app/(root)/quote/[token]/page.tsx
 * @description Dedicated public guest customer route for Figma Frame C3 Your repair quote (accept and pay)
 * and Frame C3 decline open [Steps 11, 12, 18, 19 in story].
 * 100% frictionless guest checkout: no login or account creation required.
 */

"use client";

import React, { useState, useEffect, use } from "react";
import Link from "next/link";
import { useRouter, useSearchParams } from "next/navigation";
import {
  ShieldCheck,
  CheckCircle2,
  AlertTriangle,
  ChevronDown,
  ChevronUp,
  FileText,
  Clock,
  Loader2,
  Lock,
  ArrowRight,
  ExternalLink,
} from "lucide-react";
import { toast } from "sonner";
import { repairQuoteService } from "@/lib/api/services/repair-quote.service";
import type { ApiPublicQuoteDetail } from "@/interface/repair-quote";

interface PublicQuotePageProps {
  params: Promise<{ token: string }>;
}

export default function PublicQuotePage({ params }: PublicQuotePageProps) {
  const router = useRouter();
  const searchParams = useSearchParams();
  const resolvedParams = use(params);
  const token = resolvedParams.token;

  const [isLoading, setIsLoading] = useState(true);
  const [quote, setQuote] = useState<ApiPublicQuoteDetail | null>(null);
  const [errorMsg, setErrorMsg] = useState<string | null>(null);

  // Accept Form
  const [signedName, setSignedName] = useState("");
  const [termsAccepted, setTermsAccepted] = useState(false);
  const [isProcessingPayment, setIsProcessingPayment] = useState(false);

  // Decline Accordion
  const [isDeclineOpen, setIsDeclineOpen] = useState(false);
  const [declineReason, setDeclineReason] = useState("");
  const [isDeclining, setIsDeclining] = useState(false);

  // Stripe Return State
  const isPaidReturn = searchParams.get("paid") === "1";
  const sessionId = searchParams.get("session_id") || undefined;
  const isCancelledReturn = searchParams.get("cancelled") === "1";

  useEffect(() => {
    let mounted = true;

    async function loadQuote() {
      try {
        const data = await repairQuoteService.getPublicQuote(token);
        if (!mounted) return;
        setQuote(data);
        if (data.customer?.name) {
          setSignedName(data.customer.name);
        }

        // Handle return from Stripe hosted checkout
        if (isPaidReturn && data.status !== "paid") {
          setIsProcessingPayment(true);
          try {
            await repairQuoteService.verifyPayment(token, sessionId);
            toast.success("Payment received, thank you! Your quote is paid.");
            // Reload quote to get paid status
            const fresh = await repairQuoteService.getPublicQuote(token);
            if (mounted) setQuote(fresh);
          } catch (e) {
            console.error("Verification error:", e);
          } finally {
            if (mounted) setIsProcessingPayment(false);
          }
        }
      } catch (err: unknown) {
        if (!mounted) return;
        setErrorMsg(err instanceof Error ? err.message : "Unable to load quote");
      } finally {
        if (mounted) setIsLoading(false);
      }
    }

    loadQuote();

    if (isCancelledReturn) {
      toast.info("Payment was cancelled. You can review the quote and authorize when ready.");
    }

    return () => {
      mounted = false;
    };
  }, [token, isPaidReturn, sessionId, isCancelledReturn]);

  const handleAcceptAndPay = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!termsAccepted) {
      toast.error("Please accept the terms and conditions to proceed.");
      return;
    }
    if (!signedName.trim()) {
      toast.error("Please enter your full name as your digital signature.");
      return;
    }

    try {
      setIsProcessingPayment(true);
      const res = await repairQuoteService.acceptPublicQuote(token, signedName);
      if (res.payment_url) {
        window.location.href = res.payment_url;
      }
    } catch (err: unknown) {
      const msg = err instanceof Error ? err.message : "Failed to initiate payment";
      toast.error(msg);
      setIsProcessingPayment(false);
    }
  };

  const handleDecline = async () => {
    try {
      setIsDeclining(true);
      await repairQuoteService.declinePublicQuote(token, declineReason);
      toast.success("Quote declined. Your engineer has been notified.");
      const fresh = await repairQuoteService.getPublicQuote(token);
      setQuote(fresh);
      setIsDeclineOpen(false);
    } catch (err: unknown) {
      const msg = err instanceof Error ? err.message : "Failed to decline quote";
      toast.error(msg);
    } finally {
      setIsDeclining(false);
    }
  };

  if (isLoading) {
    return (
      <div className="min-h-screen bg-[#F6F8F8] py-20 flex flex-col items-center justify-center gap-3">
        <Loader2 className="w-8 h-8 animate-spin text-[#1c7d2e]" />
        <p className="text-xs font-semibold uppercase tracking-wider text-slate-500">
          Loading your repair quote...
        </p>
      </div>
    );
  }

  if (errorMsg || !quote) {
    return (
      <div className="min-h-screen bg-[#F6F8F8] py-20 flex items-center justify-center px-4">
        <div className="max-w-md w-full bg-white p-8 rounded-2xl border border-slate-200 text-center space-y-4 shadow-sm">
          <AlertTriangle className="w-10 h-10 text-amber-500 mx-auto" />
          <h2 className="text-lg font-bold text-slate-900">Quote Not Found</h2>
          <p className="text-xs text-slate-500">{errorMsg || "This quote link is invalid or has expired."}</p>
          <Link
            href="/"
            className="inline-flex items-center justify-center px-5 py-2.5 rounded-xl bg-slate-900 text-white text-xs font-bold hover:bg-slate-800 transition-colors"
          >
            Go to MCS Network Home
          </Link>
        </div>
      </div>
    );
  }

  const partsItems = quote.items.filter((it) => it.type === "part");
  const deliveryItems = quote.items.filter((it) => it.type === "delivery");
  const labourItems = quote.items.filter((it) => it.type === "labour");

  return (
    <div className="min-h-screen bg-[#F6F8F8] py-12 px-4 sm:px-6">
      <div className="max-w-3xl mx-auto space-y-6">
        {/* Brand Header */}
        <div className="flex items-center justify-between pb-4 border-b border-slate-200">
          <div>
            <span className="text-[10px] font-bold uppercase tracking-wider text-[#1c7d2e]">
              Official Repair Quote
            </span>
            <h1 className="text-xl sm:text-2xl font-bold text-[#0F172A]">
              Quote {quote.quote_reference}
            </h1>
            <p className="text-xs text-[#64748B] mt-0.5">
              Prepared by certified mobile engineer <strong>{quote.engineer.name}</strong> • Valid until {quote.valid_until || "30 days"}
            </p>
          </div>

          <div className="text-right">
            <span
              className={`inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold border ${
                quote.status === "paid"
                  ? "bg-[#DCFCE7] text-[#166534] border-[#86EFAC]"
                  : quote.status === "declined"
                  ? "bg-[#FEE2E2] text-[#991B1B] border-[#F87171]"
                  : quote.is_expired
                  ? "bg-slate-100 text-slate-600 border-slate-200"
                  : "bg-[#EFF6FF] text-[#1E40AF] border-[#93C5FD]"
              }`}
            >
              {quote.status === "paid"
                ? "PAID & ACCEPTED"
                : quote.status === "declined"
                ? "DECLINED"
                : quote.is_expired
                ? "EXPIRED"
                : "READY TO ACCEPT"}
            </span>
          </div>
        </div>

        {/* Paid Banner Notice */}
        {quote.status === "paid" && (
          <div className="p-5 rounded-2xl bg-[#F0FDF4] border border-[#86EFAC] flex items-center justify-between shadow-xs">
            <div className="flex items-center gap-3">
              <CheckCircle2 className="w-6 h-6 text-[#16A34A] shrink-0" />
              <div>
                <h4 className="text-sm font-bold text-[#166534]">Quote Accepted & Paid</h4>
                <p className="text-xs text-[#15803D] mt-0.5">
                  Thank you! Your payment of £{quote.financials.total_amount.toFixed(2)} was received. MCS Network has ordered your parts.
                </p>
              </div>
            </div>
            <Link
              href={`/quote/${token}/invoice`}
              className="inline-flex items-center gap-1 px-4 py-2 rounded-xl bg-white border border-[#86EFAC] text-xs font-bold text-[#166534] hover:bg-emerald-50 transition-colors shadow-xs"
            >
              <span>View Invoice</span>
              <ExternalLink className="w-3.5 h-3.5" />
            </Link>
          </div>
        )}

        {/* Vehicle & Customer Summary */}
        <div className="p-5 rounded-2xl bg-white border border-[#E2E8F0] shadow-xs grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div>
            <span className="text-[10px] font-bold uppercase tracking-wider text-[#64748B]">
              Vehicle Details
            </span>
            <p className="text-sm font-bold text-[#0F172A] mt-1">
              {quote.vehicle.make} {quote.vehicle.model}
            </p>
            <p className="text-xs text-[#64748B]">{quote.vehicle.registration_number || "REGISTRATION PENDING"}</p>
          </div>
          <div>
            <span className="text-[10px] font-bold uppercase tracking-wider text-[#64748B]">
              Customer Details
            </span>
            <p className="text-sm font-bold text-[#0F172A] mt-1">{quote.customer.name}</p>
            <p className="text-xs text-[#64748B]">{quote.customer.postcode}</p>
          </div>
        </div>

        {/* Itemized Lines Card */}
        <div className="p-6 rounded-2xl bg-white border border-[#E2E8F0] shadow-xs space-y-4">
          <h3 className="text-xs font-bold uppercase tracking-wider text-[#64748B] pb-3 border-b border-[#F1F5F9]">
            Itemized Repair Breakdown
          </h3>

          <div className="divide-y divide-[#F1F5F9]">
            {/* Parts */}
            {partsItems.map((item) => (
              <div key={item.id} className="py-3 flex justify-between items-center text-xs">
                <div>
                  <p className="font-bold text-[#0F172A]">{item.description}</p>
                  <p className="text-[11px] text-[#64748B]">Replacement OEM Part</p>
                </div>
                <span className="font-bold text-[#0F172A]">
                  £{item.total_price.toFixed(2)}
                </span>
              </div>
            ))}

            {/* Labour */}
            {labourItems.map((item) => (
              <div key={item.id} className="py-3 flex justify-between items-center text-xs">
                <div>
                  <p className="font-bold text-[#0F172A]">{item.description}</p>
                  <p className="text-[11px] text-[#64748B]">
                    Certified Mobile Labour ({item.hours}h @ £80.00/hr)
                  </p>
                </div>
                <span className="font-bold text-[#0F172A]">
                  £{item.total_price.toFixed(2)}
                </span>
              </div>
            ))}

            {/* Delivery */}
            {deliveryItems.map((item) => (
              <div key={item.id} className="py-3 flex justify-between items-center text-xs">
                <div>
                  <p className="font-bold text-[#0F172A]">{item.description}</p>
                  <p className="text-[11px] text-[#64748B]">Supplier Carriage at cost</p>
                </div>
                <span className="font-bold text-[#0F172A]">
                  £{item.total_price.toFixed(2)}
                </span>
              </div>
            ))}
          </div>

          {/* Subtotals & Total */}
          <div className="pt-4 border-t border-[#E2E8F0] space-y-2 text-xs">
            <div className="flex justify-between text-[#64748B]">
              <span>Subtotal (before VAT)</span>
              <span className="font-bold text-[#0F172A]">
                £{quote.financials.subtotal.toFixed(2)}
              </span>
            </div>
            <div className="flex justify-between text-[#64748B]">
              <span>VAT (20%)</span>
              <span className="font-bold text-[#0F172A]">
                £{quote.financials.vat_amount.toFixed(2)}
              </span>
            </div>
            <div className="flex justify-between pt-3 border-t border-[#E2E8F0] text-base font-bold text-[#0F172A]">
              <span>Total Payable</span>
              <span className="text-xl text-[#1c7d2e]">
                £{quote.financials.total_amount.toFixed(2)}
              </span>
            </div>
          </div>
        </div>

        {/* Accept & Pay Section (Figma Frame C3) */}
        {quote.status !== "paid" && quote.status !== "declined" && !quote.is_expired && (
          <form onSubmit={handleAcceptAndPay} className="p-6 rounded-2xl bg-white border border-[#E2E8F0] shadow-sm space-y-5">
            <h3 className="text-sm font-bold text-[#0F172A]">
              Accept this quote
            </h3>

            <div className="space-y-3">
              <label className="flex items-start gap-2.5 cursor-pointer">
                <input
                  type="checkbox"
                  checked={termsAccepted}
                  onChange={(e) => setTermsAccepted(e.target.checked)}
                  className="mt-0.5 rounded-sm border-slate-300 text-[#1c7d2e] focus:ring-[#1c7d2e]"
                />
                <span className="text-xs text-[#475569]">
                  I confirm that I have reviewed the itemized quote above and agree to the MCS Network repair terms of service and warranty policies.
                </span>
              </label>

              <div>
                <label className="text-[11px] font-bold uppercase text-[#64748B] block mb-1">
                  Type your full name as digital signature
                </label>
                <input
                  type="text"
                  required
                  value={signedName}
                  onChange={(e) => setSignedName(e.target.value)}
                  placeholder="e.g. Sarah Johnson"
                  className="w-full text-xs font-semibold px-3.5 py-2.5 rounded-xl border border-[#CBD5E1] text-[#0F172A] focus:outline-hidden focus:border-[#1c7d2e]"
                />
              </div>
            </div>

            <button
              type="submit"
              disabled={isProcessingPayment || !termsAccepted || !signedName.trim()}
              className="w-full inline-flex items-center justify-center gap-2 py-3.5 px-6 rounded-xl bg-[#1c7d2e] hover:bg-[#15511f] text-white text-sm font-bold transition-all shadow-sm cursor-pointer disabled:opacity-60"
            >
              {isProcessingPayment ? (
                <Loader2 className="w-4 h-4 animate-spin" />
              ) : (
                <Lock className="w-4 h-4" />
              )}
              <span>Accept and pay £{quote.financials.total_amount.toFixed(2)}</span>
            </button>

            <p className="text-[11px] text-[#64748B] text-center">
              Payments are processed securely via Stripe. 100% money-back guarantee if the engineer cannot complete the agreed repair.
            </p>
          </form>
        )}

        {/* Decline Collapsible Accordion (Figma Frame C3 decline open) */}
        {quote.status !== "paid" && quote.status !== "declined" && !quote.is_expired && (
          <div className="rounded-2xl border border-slate-200 bg-white overflow-hidden shadow-xs">
            <button
              type="button"
              onClick={() => setIsDeclineOpen(!isDeclineOpen)}
              className="w-full px-5 py-4 flex items-center justify-between text-left text-xs font-bold text-slate-600 hover:text-slate-900 transition-colors"
            >
              <span>Decline this quote</span>
              {isDeclineOpen ? <ChevronUp className="w-4 h-4" /> : <ChevronDown className="w-4 h-4" />}
            </button>

            {isDeclineOpen && (
              <div className="p-5 pt-0 border-t border-slate-100 space-y-4">
                <p className="text-xs text-slate-500">
                  If the price is higher than expected or you wish to adjust the scope of work, let your engineer know. Nothing is charged.
                </p>

                <div>
                  <label className="text-[11px] font-bold uppercase text-slate-500 block mb-1">
                    Reason (optional)
                  </label>
                  <textarea
                    value={declineReason}
                    onChange={(e) => setDeclineReason(e.target.value)}
                    placeholder="e.g. The price is higher than I expected, can we look at alternative parts?"
                    className="w-full text-xs font-semibold p-3 rounded-xl border border-slate-300 text-slate-900 focus:outline-hidden focus:border-red-500 min-h-[70px]"
                  />
                </div>

                <div className="flex justify-end">
                  <button
                    type="button"
                    onClick={handleDecline}
                    disabled={isDeclining}
                    className="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-red-600 hover:bg-red-700 text-white text-xs font-bold transition-all shadow-xs cursor-pointer disabled:opacity-60"
                  >
                    {isDeclining && <Loader2 className="w-3.5 h-3.5 animate-spin" />}
                    <span>Decline quote</span>
                  </button>
                </div>
              </div>
            )}
          </div>
        )}
      </div>
    </div>
  );
}

