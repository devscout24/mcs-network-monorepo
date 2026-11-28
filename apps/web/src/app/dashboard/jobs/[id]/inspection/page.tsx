/**
 * @file src/app/dashboard/jobs/[id]/inspection/page.tsx
 * @description Dedicated route for executing the Motorhome & Caravan Digital Inspection Form.
 * Directly links from Job Details, loads live inspection data via inspectionService,
 * and implements Figma nodes 1366-137 & 1366-180.
 */

"use client";

import { useEffect, useState, use } from "react";
import Link from "next/link";
import { Loader2, AlertTriangle, ArrowLeft } from "lucide-react";
import dynamic from "next/dynamic";
import { DashboardShell } from "@/components/dashboard/dashboard-shell";
import { useEngineerAuth } from "@/context/engineer-auth-context";
import { inspectionService } from "@/lib/api/services/inspection.service";
import { logger } from "@/lib/logger";

const InspectionWizard = dynamic(
  () =>
    import("@/components/dashboard/inspection/inspection-wizard").then(
      (mod) => mod.InspectionWizard
    ),
  {
    ssr: false,
    loading: () => (
      <div className="p-12 text-center">
        <Loader2 className="w-8 h-8 animate-spin text-[#1c7d2e] mx-auto mb-3" />
        <p className="text-sm text-muted-foreground font-medium">Loading digital inspection workspace...</p>
      </div>
    ),
  }
);
import type {
  InspectionHeaderData,
  InspectionFormData,
  InspectionSectionDef,
  ChecklistResponseStatus,
  DampViewKey,
  DampBandKey,
  DampViewData,
  DampIconType,
  CaravanTorqueData,
  InspectionWizardStep,
} from "@/interface/inspection";
import { useSearchParams } from "next/navigation";

interface InspectionPageRouteProps {
  params: Promise<{ id: string }>;
}

export default function InspectionPageRoute({ params }: InspectionPageRouteProps) {
  const resolvedParams = use(params);
  const id = resolvedParams.id;

  const searchParams = useSearchParams();
  const typeParam = searchParams?.get("type") || searchParams?.get("vehicle");
  const stepParam = (searchParams?.get("step") || undefined) as InspectionWizardStep | undefined;
  const isCaravanQuery = typeParam === "caravan";

  const { profile: authProfile } = useEngineerAuth();
  const currentProfile = authProfile ?? undefined;

  const [headerData, setHeaderData] = useState<InspectionHeaderData>({
    customerName: "",
    customerAddress: "",
    appointmentDate: "",
    makeModel: "",
    vin: "",
    registration: undefined,
    mileage: undefined,
    jobReference: id,
    serviceTitle: isCaravanQuery ? "Caravan Service & Damp Report" : "Habitation check",
  });

  const [initialFormData, setInitialFormData] = useState<Partial<InspectionFormData> | undefined>(
    undefined
  );
  const [customSections, setCustomSections] = useState<readonly InspectionSectionDef[] | undefined>(
    undefined
  );
  const [isSubmitted, setIsSubmitted] = useState<boolean>(false);
  const [isLoading, setIsLoading] = useState<boolean>(true);
  const [error, setError] = useState<string | null>(null);

  useEffect(() => {
    let mounted = true;

    async function loadInspectionData() {
      try {
        setError(null);
        if (!id.startsWith("job-") && id !== "demo") {
          const res = await inspectionService.getInspection(id);
          if (mounted && res) {
            const isCaravan = res.form?.key === "caravan";

            // Map header
            const appointmentStr = res.header?.appointment_date
              ? `${res.header.appointment_date}${res.header?.appointment_time_slot ? ` (${res.header.appointment_time_slot})` : ""}`
              : "";

            setHeaderData({
              customerName: res.header?.customer_name || "",
              customerAddress: res.header?.customer_address || "",
              appointmentDate: appointmentStr,
              makeModel: res.header?.make_model || "",
              vin: res.header?.vin || "",
              registration: isCaravan ? undefined : res.header?.registration || undefined,
              mileage: isCaravan ? undefined : res.header?.mileage || undefined,
              jobReference: res.header?.job_reference || id,
              serviceTitle: isCaravan
                ? "Caravan Service & Damp Report"
                : (res.header?.service_title || res.form?.name || "Motorhome Habitation Check"),
            });

            // Map dynamic sections if provided
            if (res.form?.sections && res.form.sections.length > 0) {
              const mappedSections: InspectionSectionDef[] = res.form.sections.map((sec) => ({
                key: sec.key,
                name: sec.name,
                items: sec.items.map((it) => ({
                  id: String(it.id),
                  label: it.label,
                  responseType: it.response_type,
                })),
              }));
              setCustomSections(mappedSections);
            }

            // Map checklist responses, notes, and photos
            const responsesMap: Record<string, ChecklistResponseStatus> = {};
            const notesMap: Record<string, string> = {};
            const photosMap: Record<string, string> = {};

            (res.responses || []).forEach((r) => {
              const key = String(r.inspection_item_id || r.id);
              if (r.status) {
                responsesMap[key] = r.status as ChecklistResponseStatus;
              }
              if (r.notes) {
                notesMap[key] = r.notes;
              }
              if (r.photo_url) {
                photosMap[key] = r.photo_url;
              }
            });

            // Map damp views
            const defaultViews: DampViewKey[] = ["front", "rear", "nearside", "offside", "ceiling", "floor"];
            const dampDataMap: Record<DampViewKey, DampViewData> = {
              front: { pins: [], icons: [] },
              rear: { pins: [], icons: [] },
              nearside: { pins: [], icons: [] },
              offside: { pins: [], icons: [] },
              ceiling: { pins: [], icons: [] },
              floor: { pins: [], icons: [] },
            };

            defaultViews.forEach((v) => {
              const viewReadings = res.damp?.readings?.[v] || [];
              const viewIcons = res.damp?.icons?.[v] || [];

              dampDataMap[v] = {
                pins: viewReadings.map((rd) => ({
                  id: String(rd.id),
                  x: rd.x,
                  y: rd.y,
                  value: rd.value,
                  band: (rd.band || "green") as DampBandKey,
                })),
                icons: viewIcons.map((ic) => ({
                  id: ic.id,
                  type: ic.type as DampIconType,
                  x: ic.x,
                  y: ic.y,
                  rotation: ic.rotation,
                  scale: ic.scale,
                })),
              };
            });

            // Map media
            const photoList = (res.media || [])
              .filter((m) => m.media_type === "photo")
              .map((m) => ({
                id: String(m.id),
                type: "photo" as const,
                name: m.caption || `Photo ${m.id}`,
                url: m.url,
              }));

            const videoItem = (res.media || []).find((m) => m.media_type === "video");

            setInitialFormData({
              vehicleType: isCaravan ? "caravan" : "motorhome",
              vin: res.header?.vin || "",
              registration: res.header?.registration || "",
              mileage: res.header?.mileage || "",
              jobReference: res.header?.job_reference || id,
              checklistResponses: responsesMap,
              checklistNotes: notesMap,
              checklistPhotos: photosMap,
              safetyDates: {
                smoke: res.safety_dates?.smoke || "",
                co: res.safety_dates?.co || "",
                ext: res.safety_dates?.ext || "",
              },
              eicr: (res.eicr as InspectionFormData["eicr"]) || "",
              observations: Array.isArray(res.observations)
                ? res.observations.map((o: unknown) => {
                    if (typeof o === "string") return { text: o, repaired: false };
                    if (o && typeof o === "object") {
                      const obj = o as Record<string, unknown>;
                      return {
                        text: obj.text != null ? String(obj.text) : (obj.description != null ? String(obj.description) : ""),
                        repaired: Boolean(obj.repaired),
                      };
                    }
                    return { text: "", repaired: false };
                  })
                : [{ text: "", repaired: false }],
              handoverChecks: (res.handover_checks as Record<string, boolean | "N/A">) || {},
              testReadings: {
                bat: res.test_readings?.bat || "",
                rcd1: res.test_readings?.rcd1 || "",
                rcd5: res.test_readings?.rcd5 || "",
                earth: res.test_readings?.earth || "",
                cont: res.test_readings?.cont || "",
                chg: res.test_readings?.chg || "",
                hose: res.test_readings?.hose || "",
                reg: res.test_readings?.reg || "",
              },
              tyres: (res.tyres as Record<string, string>) || {},
              tyreNotFitted: (res.tyre_not_fitted as unknown as Record<number, boolean>) || {},
              torque: (res.torque as unknown as CaravanTorqueData) || { torque: "", tsig: "", tname: "", tsig2: "", tname2: "" },
              dampComments: res.damp?.comments || "",
              meterConditions: {
                calibration: res.damp?.meter_conditions?.calibration || "",
                weather: res.damp?.meter_conditions?.weather || "",
                temperature: res.damp?.meter_conditions?.temperature || "",
                meterModel: res.damp?.meter_conditions?.meterModel || "",
              },
              dampData: dampDataMap,
              photoProof: photoList,
              videoProof: videoItem
                ? {
                    id: String(videoItem.id),
                    type: "video" as const,
                    name: videoItem.caption || "Inspection video walkaround",
                    url: videoItem.url,
                  }
                : null,
              signatures: {
                engineerSignature: res.signatures?.engineer?.url,
                engineerSignedAt: res.signatures?.engineer?.signed_at,
                customerSignature: res.signatures?.customer?.url,
                customerSignedAt: res.signatures?.customer?.signed_at,
                mcsSignature: res.signatures?.mcs?.url,
              },
              bypassValidation: Boolean(res.bypass_validation),
            });

            setIsSubmitted(res.status === "submitted");
          } else if (mounted) {
            setError("No inspection data found for this job.");
          }
        } else {
          // Demo / prototype mode fallback
          setInitialFormData({
            vehicleType: isCaravanQuery ? "caravan" : "motorhome",
          });
        }
      } catch (err) {
        logger.error("Could not load backend inspection data:", err);
        if (mounted) {
          setError(
            err instanceof Error
              ? err.message
              : "Failed to load inspection data from server. Please return to the job dossier or try again."
          );
        }
      } finally {
        if (mounted) {
          setIsLoading(false);
        }
      }
    }

    loadInspectionData();

    return () => {
      mounted = false;
    };
  }, [id, isCaravanQuery]);

  return (
    <DashboardShell
      title={headerData.serviceTitle || "Digital Inspection & Damp Report"}
      profile={currentProfile}
      activeRoute="/dashboard/jobs"
    >
      {error ? (
        <div className="py-16 max-w-lg mx-auto text-center space-y-4 px-4">
          <div className="w-12 h-12 rounded-full bg-red-50 text-red-600 flex items-center justify-center mx-auto shadow-xs">
            <AlertTriangle className="w-6 h-6" />
          </div>
          <div>
            <h2 className="text-lg font-bold text-[#0F172A]">Failed to Load Digital Inspection</h2>
            <p className="text-xs text-[#64748B] mt-1.5 leading-relaxed">{error}</p>
          </div>
          <div className="flex items-center justify-center gap-3 pt-3">
            <Link
              href={`/dashboard/jobs/${id}`}
              className="inline-flex items-center gap-1.5 px-5 py-2.5 rounded-full border border-[#CBD5E1] bg-white text-xs font-semibold text-[#334155] hover:bg-slate-50 transition-colors shadow-2xs"
            >
              <ArrowLeft className="w-3.5 h-3.5" />
              <span>Return to Job Dossier</span>
            </Link>
            <button
              type="button"
              onClick={() => {
                setIsLoading(true);
                setError(null);
                // Trigger re-fetch
                window.location.reload();
              }}
              className="inline-flex items-center px-5 py-2.5 rounded-full bg-[#15803D] hover:bg-[#166534] text-white text-xs font-semibold shadow-xs transition-colors cursor-pointer"
            >
              Retry
            </button>
          </div>
        </div>
      ) : isLoading ? (
        <div className="py-24 flex flex-col items-center justify-center gap-3">
          <Loader2 className="w-8 h-8 animate-spin text-[#1c7d2e]" />
          <p className="text-xs font-semibold uppercase tracking-wider text-slate-400">
            Initializing digital inspection wizard...
          </p>
        </div>
      ) : (
        <InspectionWizard
          key={`${id}-${headerData.jobReference}-${initialFormData?.vehicleType || "init"}`}
          jobId={id}
          initialHeader={headerData}
          initialFormData={initialFormData}
          initialStep={stepParam}
          customSections={customSections}
          isSubmitted={isSubmitted}
        />
      )}
    </DashboardShell>
  );
}
