import type { Metadata } from "next";
import { TooltipProvider } from "@/components/ui/tooltip";
import { EngineerAuthProvider } from "@/context/engineer-auth-context";
import { EngineerAuthGuard } from "@/components/dashboard/engineer-auth-guard";

export const metadata: Metadata = {
  title: "Engineer Dashboard | MCS Network",
  description:
    "Certified motorhome and caravan engineers across the UK. Manage appointments, digital checklists, schedule diary, and earnings.",
};

export default function DashboardLayout({
  children,
}: {
  children: React.ReactNode;
}) {
  return (
    <TooltipProvider>
      <EngineerAuthProvider>
        <EngineerAuthGuard>{children}</EngineerAuthGuard>
      </EngineerAuthProvider>
    </TooltipProvider>
  );
}
