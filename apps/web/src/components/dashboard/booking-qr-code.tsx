/**
 * @file src/components/dashboard/booking-qr-code.tsx
 * @description Vector QR Code display and export component matching Figma node-id=1185-2523.
 */

"use client";

import { useId, useMemo, useRef } from "react";
import QRCode from "qrcode";
import { Button } from "@/components/ui/button";
import { cn } from "@/lib/utils";

export interface BookingQrCodeProps {
  /** Full canonical URL encoded inside the scannable QR code (e.g. https://mcsnetwork.co.uk/book/dave-miller) */
  bookingUrl?: string;
  /** Engineer slug used for download filenames */
  slug?: string;
  /** Engineer or campaign name for file naming */
  engineerName?: string;
  /** Heading for the QR section */
  heading?: string;
  /** Explanatory subtext */
  description?: string;
  /** Caption note at the bottom */
  captionNotice?: string;
  /** Optional custom CSS classes */
  className?: string;
}

const QUIET_ZONE_MODULES = 4;

export function BookingQrCode({
  bookingUrl,
  slug: slugProp,
  engineerName = "Certified Engineer",
  heading = "Scan to book with your Certified Engineer",
  description = "Print this on your flyers. Customers who scan it go straight to the booking flow, and the job is offered to you first.",
  captionNotice = "Print-ready, high resolution. Never expires.",
  className,
}: BookingQrCodeProps) {
  const svgRef = useRef<SVGSVGElement>(null);
  const qrId = useId();

  const slug =
    slugProp?.trim() ||
    engineerName
      .toLowerCase()
      .replace(/[^a-z0-9]+/g, "-")
      .replace(/^-|-$/g, "") ||
    "engineer";

  const targetUrl =
    bookingUrl?.trim() || `https://mcsnetwork.co.uk/book/${slug}`;

  const qrMatrix = useMemo(() => {
    const qr = QRCode.create(targetUrl, { errorCorrectionLevel: "M" });
    const size = qr.modules.size;
    const rows: boolean[][] = [];
    for (let r = 0; r < size; r++) {
      const row: boolean[] = [];
      for (let c = 0; c < size; c++) {
        row.push(Boolean(qr.modules.get(r, c)));
      }
      rows.push(row);
    }
    return { size, rows };
  }, [targetUrl]);

  const totalModules = qrMatrix.size + QUIET_ZONE_MODULES * 2;

  const handleDownloadSvg = () => {
    if (!svgRef.current) return;
    const clone = svgRef.current.cloneNode(true) as SVGSVGElement;
    clone.setAttribute("width", "1024");
    clone.setAttribute("height", "1024");
    const svgData = new XMLSerializer().serializeToString(clone);
    const svgBlob = new Blob([svgData], { type: "image/svg+xml;charset=utf-8" });
    const svgUrl = URL.createObjectURL(svgBlob);
    const downloadLink = document.createElement("a");
    downloadLink.href = svgUrl;
    downloadLink.download = `mcs-network-qr-${slug}.svg`;
    document.body.appendChild(downloadLink);
    downloadLink.click();
    document.body.removeChild(downloadLink);
    URL.revokeObjectURL(svgUrl);
  };

  const handleDownloadPng = async () => {
    try {
      const pngUrl = await QRCode.toDataURL(targetUrl, {
        width: 1024,
        margin: QUIET_ZONE_MODULES,
        errorCorrectionLevel: "M",
        color: {
          dark: "#111113",
          light: "#ffffff",
        },
      });
      const downloadLink = document.createElement("a");
      downloadLink.href = pngUrl;
      downloadLink.download = `mcs-network-qr-${slug}.png`;
      document.body.appendChild(downloadLink);
      downloadLink.click();
      document.body.removeChild(downloadLink);
    } catch {
      if (!svgRef.current) return;
      const svgData = new XMLSerializer().serializeToString(svgRef.current);
      const img = new Image();
      const svgBlob = new Blob([svgData], { type: "image/svg+xml;charset=utf-8" });
      const url = URL.createObjectURL(svgBlob);

      img.onload = () => {
        const canvas = document.createElement("canvas");
        canvas.width = 1024;
        canvas.height = 1024;
        const ctx = canvas.getContext("2d");
        if (ctx) {
          ctx.fillStyle = "#ffffff";
          ctx.fillRect(0, 0, canvas.width, canvas.height);
          ctx.drawImage(img, 0, 0, 1024, 1024);

          const pngUrl = canvas.toDataURL("image/png");
          const downloadLink = document.createElement("a");
          downloadLink.href = pngUrl;
          downloadLink.download = `mcs-network-qr-${slug}.png`;
          document.body.appendChild(downloadLink);
          downloadLink.click();
          document.body.removeChild(downloadLink);
        }
        URL.revokeObjectURL(url);
      };

      img.src = url;
    }
  };

  return (
    <div
      className={cn(
        "flex flex-col md:flex-row items-start md:items-center gap-6 lg:gap-10",
        className
      )}
    >
      {/* QR Code Container */}
      <div
        className="bg-white border border-[#edf1f3] rounded-2xl p-3 shadow-xs shrink-0 self-start"
        data-qr-url={targetUrl}
      >
        <svg
          ref={svgRef}
          id={qrId}
          viewBox={`0 0 ${totalModules} ${totalModules}`}
          shapeRendering="crispEdges"
          className="w-40 h-40 sm:w-44 sm:h-44 md:w-48 md:h-48 block"
          xmlns="http://www.w3.org/2000/svg"
          aria-label={`QR Code to book with ${engineerName}`}
        >
          <rect width={totalModules} height={totalModules} fill="#ffffff" />
          <g fill="#111113">
            {qrMatrix.rows.map((row, rIdx) =>
              row.map((cell, cIdx) =>
                cell ? (
                  <rect
                    key={`${rIdx}-${cIdx}`}
                    x={cIdx + QUIET_ZONE_MODULES}
                    y={rIdx + QUIET_ZONE_MODULES}
                    width={1}
                    height={1}
                  />
                ) : null
              )
            )}
          </g>
        </svg>
      </div>

      {/* Action and Description */}
      <div className="space-y-4 max-w-xl">
        <div>
          <h3 className="text-base sm:text-lg font-bold text-[#111113]">
            {heading}
          </h3>
          <p className="text-xs sm:text-sm text-[#6b7280] mt-1.5 leading-relaxed">
            {description}
          </p>
        </div>

        {/* Download Buttons matching Figma */}
        <div className="flex flex-wrap items-center gap-3 pt-1">
          <Button
            type="button"
            onClick={handleDownloadPng}
            className="rounded-full bg-[#1c7d2e] hover:bg-[#166524] text-white font-semibold text-xs sm:text-sm px-6 h-10 shadow-xs cursor-pointer"
          >
            Download PNG
          </Button>

          <Button
            type="button"
            variant="outline"
            onClick={handleDownloadSvg}
            className="rounded-full border border-slate-200 bg-white hover:bg-slate-50 text-[#111113] font-semibold text-xs sm:text-sm px-6 h-10 shadow-none cursor-pointer"
          >
            Download SVG
          </Button>
        </div>

        {captionNotice && (
          <p className="text-[11px] sm:text-xs text-[#6b7280]">
            {captionNotice}
          </p>
        )}
      </div>
    </div>
  );
}
