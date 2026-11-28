/**
 * @file src/app/(root)/quote/[token]/invoice/page.tsx
 * @description Dedicated route for Figma Frame C4 Invoice (kept for the customer) [Step 21 in story].
 * Online invoice view with PAID badge, print/PDF button, and complete breakdown.
 */

"use client";

import React, { useState, useEffect, use } from "react";
import Link from "next/link";
import {
  Printer,
  CheckCircle2,
  ArrowLeft,
  Loader2,
  AlertTriangle,
} from "lucide-react";
import { repairQuoteService } from "@/lib/api/services/repair-quote.service";
import type { ApiPublicInvoiceDetail } from "@/interface/repair-quote";

interface InvoicePageProps {
  params: Promise<{ token: string }>;
}

export default function InvoicePage({ params }: InvoicePageProps) {
  const resolvedParams = use(params);
  const token = resolvedParams.token;

  const [isLoading, setIsLoading] = useState(true);
  const [invoice, setInvoice] = useState<ApiPublicInvoiceDetail | null>(null);
  const [errorMsg, setErrorMsg] = useState<string | null>(null);

  useEffect(() => {
    let mounted = true;
    async function loadInvoice() {
      try {
        const data = await repairQuoteService.getPublicInvoice(token);
        if (mounted) setInvoice(data);
      } catch (err: unknown) {
        if (mounted) setErrorMsg(err instanceof Error ? err.message : "Unable to load invoice");
      } finally {
        if (mounted) setIsLoading(false);
      }
    }

    loadInvoice();
    return () => {
      mounted = false;
    };
  }, [token]);

  const handlePrint = () => {
    if (typeof window !== "undefined") {
      window.print();
    }
  };

  if (isLoading) {
    return (
      <div className="min-h-screen bg-[#F6F8F8] py-20 flex flex-col items-center justify-center gap-3">
        <Loader2 className="w-8 h-8 animate-spin text-[#1c7d2e]" />
        <p className="text-xs font-semibold uppercase tracking-wider text-slate-500">
          Loading your invoice...
        </p>
      </div>
    );
  }

  if (errorMsg || !invoice) {
    return (
      <div className="min-h-screen bg-[#F6F8F8] py-20 flex items-center justify-center px-4">
        <div className="max-w-md w-full bg-white p-8 rounded-2xl border border-slate-200 text-center space-y-4 shadow-sm">
          <AlertTriangle className="w-10 h-10 text-amber-500 mx-auto" />
          <h2 className="text-lg font-bold text-slate-900">Invoice Not Found</h2>
          <p className="text-xs text-slate-500">{errorMsg || "Unable to locate invoice."}</p>
          <Link
            href={`/quote/${token}`}
            className="inline-flex items-center justify-center px-5 py-2.5 rounded-xl bg-slate-900 text-white text-xs font-bold hover:bg-slate-800 transition-colors"
          >
            Back to Quote
          </Link>
        </div>
      </div>
    );
  }

  return (
    <div className="min-h-screen bg-[#F6F8F8] py-12 px-4 sm:px-6 print:p-0 print:bg-white">
      <div className="max-w-3xl mx-auto space-y-6">
        {/* Navigation & Print Actions */}
        <div className="flex items-center justify-between pb-4 border-b border-slate-200 print:hidden">
          <Link
            href={`/quote/${token}`}
            className="inline-flex items-center gap-2 text-xs font-bold text-[#64748B] hover:text-[#0F172A] transition-colors"
          >
            <ArrowLeft className="w-4 h-4" />
            <span>Back to Quote</span>
          </Link>

          <button
            type="button"
            onClick={handlePrint}
            className="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-white border border-[#CBD5E1] hover:bg-slate-50 text-xs font-bold text-[#0F172A] transition-all cursor-pointer shadow-xs"
          >
            <Printer className="w-4 h-4" />
            <span>Print / Save PDF</span>
          </button>
        </div>

        {/* Invoice Container Card */}
        <div className="bg-white p-8 sm:p-10 rounded-2xl border border-[#E2E8F0] shadow-sm space-y-8 print:border-none print:shadow-none print:p-0">
          {/* Invoice Header */}
          <div className="flex flex-col sm:flex-row sm:items-start justify-between gap-4 pb-6 border-b border-[#F1F5F9]">
            <div>
              <span className="text-[10px] font-bold uppercase tracking-wider text-[#1c7d2e] block">
                Official Receipt & Tax Invoice
              </span>
              <h1 className="text-2xl font-bold text-[#0F172A] mt-1">
                {invoice.invoice_reference}
              </h1>
              <p className="text-xs text-[#64748B] mt-0.5">
                Related Quote: {invoice.quote_reference} • Paid on {invoice.paid_at || new Date().toLocaleDateString("en-GB")}
              </p>
            </div>

            <div className="text-left sm:text-right">
              <span className="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-[#DCFCE7] text-[#166534] border border-[#86EFAC]">
                <CheckCircle2 className="w-3.5 h-3.5" />
                <span>{invoice.status}</span>
              </span>
            </div>
          </div>

          {/* Parties Grid */}
          <div className="grid grid-cols-1 sm:grid-cols-2 gap-6 text-xs">
            <div>
              <span className="text-[10px] font-bold uppercase text-[#64748B] block mb-1">
                Billed To (Customer)
              </span>
              <p className="font-bold text-[#0F172A] text-sm">{invoice.customer.name}</p>
              <p className="text-[#475569] mt-0.5">{invoice.customer.email}</p>
              <p className="text-[#475569]">{invoice.customer.address}</p>
              <p className="text-[#475569]">{invoice.customer.postcode}</p>
            </div>

            <div>
              <span className="text-[10px] font-bold uppercase text-[#64748B] block mb-1">
                Service Provider
              </span>
              <p className="font-bold text-[#0F172A] text-sm">MCS Network UK Ltd</p>
              <p className="text-[#475569] mt-0.5">Assigned Engineer: {invoice.engineer.name}</p>
              <p className="text-[#475569]">
                Vehicle: {invoice.vehicle.make} {invoice.vehicle.model} ({invoice.vehicle.registration_number})
              </p>
            </div>
          </div>

          {/* Line Items Table */}
          <div className="space-y-3">
            <h3 className="text-xs font-bold uppercase tracking-wider text-[#64748B] pb-2 border-b border-[#F1F5F9]">
              Itemized Charges
            </h3>

            <table className="w-full text-xs">
              <thead>
                <tr className="border-b border-[#E2E8F0] text-left text-[#64748B]">
                  <th className="py-2 font-bold">Description</th>
                  <th className="py-2 font-bold text-center">Type</th>
                  <th className="py-2 font-bold text-right">Amount</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-[#F1F5F9]">
                {invoice.items.map((it, idx) => (
                  <tr key={idx}>
                    <td className="py-3 text-[#0F172A] font-semibold">
                      {it.description}
                      {it.hours ? ` (${it.hours} hrs)` : ""}
                    </td>
                    <td className="py-3 text-center text-[#64748B] uppercase text-[10px] font-bold">
                      {it.type}
                    </td>
                    <td className="py-3 text-right text-[#0F172A] font-bold">
                      £{it.total_price.toFixed(2)}
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>

          {/* Totals */}
          <div className="pt-4 border-t border-[#E2E8F0] space-y-2 text-xs max-w-xs ml-auto">
            <div className="flex justify-between text-[#64748B]">
              <span>Subtotal</span>
              <span className="font-bold text-[#0F172A]">
                £{invoice.financials.subtotal.toFixed(2)}
              </span>
            </div>
            <div className="flex justify-between text-[#64748B]">
              <span>VAT (20%)</span>
              <span className="font-bold text-[#0F172A]">
                £{invoice.financials.vat_amount.toFixed(2)}
              </span>
            </div>
            <div className="flex justify-between pt-3 border-t border-[#E2E8F0] text-base font-bold text-[#0F172A]">
              <span>Total Paid</span>
              <span className="text-[#16a34a] text-lg">
                £{invoice.financials.total_amount.toFixed(2)}
              </span>
            </div>
          </div>

          {/* Footer note */}
          <div className="pt-6 border-t border-[#F1F5F9] text-[11px] text-[#64748B] text-center">
            <p>Thank you for choosing MCS Network. Your invoice and quote are kept together for your warranty records.</p>
            <p className="mt-1">MCS Network UK • Rogart Street Campus, 4 Rogart Street, Glasgow, G40 2AA • 0330 127 6009</p>
          </div>
        </div>
      </div>
    </div>
  );
}

