/**
 * @file src/app/(root)/repair-request/page.tsx
 * @description Customer guest repair request page matching Figma Flow 3 (Screen 01 & 02).
 */

"use client";

import React from "react";
import Link from "next/link";
import { RepairQuoteFlowContainer } from "@/components/dashboard/repair-quote/repair-quote-flow-container";

export default function PublicRepairRequestPage() {
  return (
    <div className="min-h-screen bg-[#F8FAFC] py-10 px-4 sm:px-6">
      <div className="max-w-7xl mx-auto space-y-6">
        {/* Simple Brand Header */}
        <header className="flex items-center justify-between pb-6 border-b border-[#E2E8F0]">
          <Link href="/" className="text-lg font-extrabold text-[#15803D] uppercase tracking-tight">
            MCS NETWORK
          </Link>
          <span className="text-xs font-semibold text-[#64748B]">
            UK Leisure Vehicle Repair Network
          </span>
        </header>

        <RepairQuoteFlowContainer />
      </div>
    </div>
  );
}
