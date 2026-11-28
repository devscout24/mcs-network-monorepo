/**
 * @file src/components/dashboard/inspection/use-inspection-wizard-state.ts
 * @description State and action hook extracted from InspectionWizard controller.
 * Manages form state, 7-step Figma progression, debounced autosave mirror, problem evaluation submit gates, and API submit.
 */

import { useState, useEffect, useMemo, useCallback, useRef } from "react";
import { useForm, type Resolver } from "react-hook-form";
import { zodResolver } from "@hookform/resolvers/zod";
import { toast } from "sonner";
import { useAutosave } from "./autosave-provider";
import { inspectionService } from "@/lib/api/services/inspection.service";
import { ApiError } from "@/lib/api/errors";
import { INITIAL_INSPECTION_VALUES } from "@/constants/inspection";
import {
  inspectionFormSchema,
  evaluateProblems,
  groupProblems,
} from "@/lib/validations/inspection.schema";
import type {
  InspectionFormData,
  InspectionHeaderData,
  InspectionSectionDef,
  InspectionWizardStep,
  GroupedProblem,
} from "@/interface/inspection";

export interface UseInspectionWizardOptions {
  jobId?: string | number;
  initialHeader?: Partial<InspectionHeaderData>;
  initialFormData?: Partial<InspectionFormData>;
  initialStep?: InspectionWizardStep;
  customSections?: readonly InspectionSectionDef[];
  isSubmitted?: boolean;
  onClose?: () => void;
}

const STEP_SEQUENCE: InspectionWizardStep[] = [
  "job",
  "details",
  "check",
  "final",
  "dampnotes",
  "damp",
  "proof",
  "sign",
];

export function useInspectionWizardState({
  jobId,
  initialHeader,
  initialFormData,
  initialStep,
  customSections,
  isSubmitted = false,
  onClose,
}: UseInspectionWizardOptions = {}) {
  const autosave = useAutosave();

  // Current active step
  const [currentStep, setCurrentStep] = useState<InspectionWizardStep>(() =>
    isSubmitted ? "done" : initialStep || "job"
  );
  const initialType: "motorhome" | "caravan" =
    initialFormData?.vehicleType ||
    (initialHeader?.serviceTitle?.toLowerCase().includes("caravan") ||
    initialHeader?.makeModel?.toLowerCase().includes("bailey")
      ? "caravan"
      : "motorhome");

  const [vehicleType, setVehicleType] = useState<"motorhome" | "caravan">(initialType);
  const [selectedService, setSelectedService] = useState<string>(() =>
    initialType === "caravan"
      ? "Caravan servicing"
      : "Habitation check (motorhome)"
  );
  const [showMissing, setShowMissing] = useState<boolean>(false);
  const [jumpSectionKey, setJumpSectionKey] = useState<string | undefined>(undefined);
  const [jumpItemId, setJumpItemId] = useState<string | undefined>(undefined);
  const [isSubmitting, setIsSubmitting] = useState<boolean>(false);
  const [isSavingLater, setIsSavingLater] = useState<boolean>(false);
  const bypassValidation = Boolean(initialFormData?.bypassValidation);

  // Initialize React Hook Form with Zod resolver
  const methods = useForm<InspectionFormData>({
    resolver: zodResolver(inspectionFormSchema) as unknown as Resolver<InspectionFormData>,
    defaultValues: {
      ...INITIAL_INSPECTION_VALUES,
      ...(initialFormData || {}),
      vehicleType: initialFormData?.vehicleType || vehicleType,
    },
    mode: "onChange",
  });

  const { watch, reset, getValues, setValue } = methods;
  const formData = watch();

  // Dynamic Header State
  const isCaravan = vehicleType === "caravan";

  const header: InspectionHeaderData = useMemo(() => {
    return {
      customerName: initialHeader?.customerName || "",
      customerAddress: initialHeader?.customerAddress || "",
      appointmentDate: initialHeader?.appointmentDate || "",
      makeModel: initialHeader?.makeModel || "",
      vin: initialHeader?.vin || "",
      registration: isCaravan ? undefined : initialHeader?.registration || undefined,
      mileage: isCaravan ? undefined : initialHeader?.mileage || undefined,
      jobReference: initialHeader?.jobReference || (jobId ? String(jobId) : ""),
      serviceTitle: selectedService,
    };
  }, [initialHeader, selectedService, isCaravan, jobId]);

  // Storage key for local drafting scoped to job ID and reference
  const storageKey = jobId
    ? `mcs_inspection_${jobId}`
    : header.jobReference
    ? `mcs_inspection_${header.jobReference}`
    : "mcs_inspection_draft";

  const handleVehicleTypeChange = useCallback(
    (type: "motorhome" | "caravan") => {
      setVehicleType(type);
      setValue("vehicleType", type, { shouldValidate: true, shouldDirty: true });
      if (type === "caravan") {
        setSelectedService("Caravan servicing");
      } else {
        setSelectedService("Habitation check (motorhome)");
      }
      try {
        const saved = localStorage.getItem(storageKey);
        const parsed = saved ? JSON.parse(saved) : {};
        parsed.vehicleType = type;
        localStorage.setItem(storageKey, JSON.stringify(parsed));
      } catch {
        // Ignore private browsing storage errors
      }
    },
    [setValue, storageKey]
  );

  const hydratedRef = useRef(false);

  // Hydrate from initialFormData or localStorage on mount
  useEffect(() => {
    if (hydratedRef.current) return;
    hydratedRef.current = true;

    if (initialFormData && Object.keys(initialFormData).length > 0) {
      reset({
        ...INITIAL_INSPECTION_VALUES,
        ...initialFormData,
      });
      if (initialFormData.vehicleType) {
        setVehicleType(initialFormData.vehicleType);
        setSelectedService(
          initialFormData.vehicleType === "caravan"
            ? "Caravan servicing"
            : "Habitation check (motorhome)"
        );
      }
      return;
    }

    try {
      const saved = localStorage.getItem(storageKey);
      if (saved) {
        const parsed = JSON.parse(saved);
        // Ensure vehicle type adheres to booking and cannot be flipped by a stale draft
        parsed.vehicleType = initialType;
        reset(parsed);
        setVehicleType(initialType);
        setSelectedService(
          initialType === "caravan"
            ? "Caravan servicing"
            : "Habitation check (motorhome)"
        );
      } else {
        if (header.vin) setValue("vin", header.vin);
        if (header.registration) setValue("registration", header.registration);
        if (header.mileage) setValue("mileage", header.mileage);
        if (header.jobReference) setValue("jobReference", header.jobReference);
        setValue("vehicleType", initialType);
      }
    } catch {
      // Ignore private browsing storage errors
    }
  }, [storageKey, reset, header, initialFormData, setValue]);

  // Debounced auto-save to localStorage mirror
  useEffect(() => {
    const handler = setTimeout(() => {
      try {
        localStorage.setItem(storageKey, JSON.stringify(formData));
      } catch {
        // Ignore quota errors
      }
    }, 800);

    return () => clearTimeout(handler);
  }, [formData, storageKey]);

  // Track visited steps so steps aren't marked complete prematurely before user review
  const [visitedSteps, setVisitedSteps] = useState<Set<InspectionWizardStep>>(() => new Set());
  const prevStepRef = useRef<InspectionWizardStep>(currentStep);

  useEffect(() => {
    if (prevStepRef.current && prevStepRef.current !== currentStep) {
      const exitedStep = prevStepRef.current;
      setVisitedSteps((prev) => {
        if (prev.has(exitedStep)) return prev;
        const next = new Set(prev);
        next.add(exitedStep);
        return next;
      });
    }
    prevStepRef.current = currentStep;
  }, [currentStep]);

  // Evaluate problems against submit gate rules
  const rawProblems = useMemo(() => evaluateProblems(formData, customSections), [formData, customSections]);
  const groupedFailures = useMemo(() => groupProblems(rawProblems), [rawProblems]);

  // Track completed steps for the Figma step rail
  const completedSteps = useMemo(() => {
    const map: Record<string, boolean> = {};
    const problemsByStep = new Set(rawProblems.map((p) => p.step));

    const checkableSteps: InspectionWizardStep[] = [
      "details",
      "check",
      "final",
      "dampnotes",
      "damp",
      "proof",
      "sign",
    ];

    if (isSubmitted) {
      checkableSteps.forEach((s) => {
        map[s] = true;
      });
      return map;
    }

    // 1. Details: VIN or Registration provided, or step visited & advanced
    map["details"] = Boolean(
      formData.vin?.trim() ||
      formData.registration?.trim() ||
      (visitedSteps.has("details") && currentStep !== "details")
    );

    // 2. Checklist: All checklist items answered (no gate problems) and responses exist
    const hasChecklistAnswers = Object.keys(formData.checklistResponses || {}).length > 0;
    map["check"] = !problemsByStep.has("check") && hasChecklistAnswers;

    // 3. Finalisation: No gate failures and at least some readings or step visited & advanced
    const hasAnyReadings = Object.values(formData.testReadings || {}).some((v) => Boolean(v?.trim()));
    map["final"] = !problemsByStep.has("final") && (hasAnyReadings || (visitedSteps.has("final") && currentStep !== "final"));

    // 4. Damp notes: Only marked complete if comments have actually been entered OR visited & advanced
    const hasDampNotes = Boolean(formData.dampComments?.trim());
    map["dampnotes"] = hasDampNotes || (visitedSteps.has("dampnotes") && currentStep !== "dampnotes");

    // 5. Damp survey: Completed if readings/icons placed, meter conditions entered, OR visited & advanced
    const hasDampReadingsOrIcons = Object.values(formData.dampData || {}).some(
      (view) => (view?.pins && view.pins.length > 0) || (view?.icons && view.icons.length > 0)
    );
    const hasMeterConditions = Boolean(
      formData.meterConditions?.calibration?.trim() ||
      formData.meterConditions?.temperature?.trim() ||
      formData.meterConditions?.weather?.trim() ||
      formData.meterConditions?.meterModel?.trim()
    );
    map["damp"] = hasDampReadingsOrIcons || hasMeterConditions || (visitedSteps.has("damp") && currentStep !== "damp");

    // 6. Photo proof: No gate problems and at least one media proof item uploaded
    const hasMedia = Boolean(formData.videoProof) || (formData.photoProof && formData.photoProof.length > 0);
    map["proof"] = !problemsByStep.has("proof") && hasMedia;

    // 7. Signatures: Both engineer and customer signed
    const hasSigs = Boolean(formData.signatures?.engineerSignature && formData.signatures?.customerSignature);
    map["sign"] = !problemsByStep.has("sign") && hasSigs;

    return map;
  }, [rawProblems, formData, visitedSteps, currentStep, isSubmitted]);

  // Navigation handlers
  const handleNextStep = useCallback(() => {
    const currentIndex = STEP_SEQUENCE.indexOf(currentStep);
    if (currentIndex >= 0 && currentIndex < STEP_SEQUENCE.length - 1) {
      const next = STEP_SEQUENCE[currentIndex + 1];
      setCurrentStep(next);
      window.scrollTo({ top: 0, behavior: "smooth" });
    }
  }, [currentStep]);

  const handlePrevStep = useCallback(() => {
    const currentIndex = STEP_SEQUENCE.indexOf(currentStep);
    if (currentIndex > 0) {
      const prev = STEP_SEQUENCE[currentIndex - 1];
      setCurrentStep(prev);
      window.scrollTo({ top: 0, behavior: "smooth" });
    } else {
      if (onClose) {
        onClose();
      } else {
        window.location.href = `/dashboard/jobs/${jobId || ""}`;
      }
    }
  }, [currentStep, onClose, jobId]);

  const handleSaveForLater = useCallback(async () => {
    try {
      setIsSavingLater(true);
      const values = getValues();
      await autosave.saveForLater(values as unknown as Record<string, unknown>);
      toast.success("Inspection draft saved successfully.");
    } catch {
      toast.error("Could not save draft. Changes are cached locally.");
    } finally {
      setIsSavingLater(false);
    }
  }, [autosave, getValues]);

  const handleJumpToMissing = useCallback(
    (step: InspectionWizardStep, sectionKey?: string, itemId?: string) => {
      setCurrentStep(step);
      setJumpSectionKey(sectionKey);
      setJumpItemId(itemId);
      setShowMissing(false);
      window.scrollTo({ top: 0, behavior: "smooth" });
    },
    []
  );

  const handleSubmit = useCallback(async () => {
    const problems = evaluateProblems(getValues(), customSections);
    if (problems.length > 0 && !bypassValidation) {
      setShowMissing(true);
      toast.error(
        `Inspection incomplete: ${problems.length} item${
          problems.length > 1 ? "s" : ""
        } require attention before submission.`
      );
      return;
    }

    if (problems.length > 0 && bypassValidation) {
      toast.info("Testing Mode: Submitting inspection with data validation bypassed.");
    }

    try {
      setIsSubmitting(true);
      await inspectionService.submitInspection(jobId || header.jobReference);

      try {
        localStorage.removeItem(storageKey);
      } catch {
        // Ignore storage clearance errors
      }
      setCurrentStep("done");
      toast.success("Inspection submitted successfully! Customer report generated.");
      window.scrollTo({ top: 0, behavior: "smooth" });
    } catch (err: unknown) {
      if (err instanceof ApiError && err.isValidationError) {
        setShowMissing(true);
        toast.error(err.message || "Validation errors encountered on server.");
      } else {
        toast.error(
          err instanceof Error
            ? err.message
            : "An unexpected error occurred during submission."
        );
      }
    } finally {
      setIsSubmitting(false);
    }
  }, [getValues, jobId, header.jobReference, storageKey, customSections]);

  return {
    methods,
    formData,
    currentStep,
    setCurrentStep,
    vehicleType,
    setVehicleType,
    handleVehicleTypeChange,
    selectedService,
    setSelectedService,
    showMissing,
    setShowMissing,
    jumpSectionKey,
    jumpItemId,
    isSubmitting,
    isSavingLater,
    bypassValidation,
    header,
    rawProblems,
    groupedFailures,
    completedSteps,
    handleNextStep,
    handlePrevStep,
    handleSaveForLater,
    handleJumpToMissing,
    handleSubmit,
  };
}
