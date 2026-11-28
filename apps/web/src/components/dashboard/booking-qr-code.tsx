/**
 * @file src/components/dashboard/booking-qr-code.tsx
 * @description Vector QR Code display and export component matching Figma node-id=1185-2523.
 */

"use client";

import { useId, useRef } from "react";
import { Button } from "@/components/ui/button";
import { cn } from "@/lib/utils";

export interface BookingQrCodeProps {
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

// 25x25 Matrix representing demo QR code for Tom Mitchell's booking flow
const QR_MATRIX: number[][] = [
  [1, 1, 1, 1, 1, 1, 1, 0, 1, 0, 1, 0, 1, 1, 0, 1, 0, 0, 1, 1, 1, 1, 1, 1, 1],
  [1, 0, 0, 0, 0, 0, 1, 0, 0, 1, 0, 1, 0, 0, 1, 0, 1, 0, 1, 0, 0, 0, 0, 0, 1],
  [1, 0, 1, 1, 1, 0, 1, 0, 1, 1, 1, 0, 1, 0, 1, 1, 0, 0, 1, 0, 1, 1, 1, 0, 1],
  [1, 0, 1, 1, 1, 0, 1, 0, 0, 0, 1, 1, 0, 1, 0, 0, 1, 0, 1, 0, 1, 1, 1, 0, 1],
  [1, 0, 1, 1, 1, 0, 1, 0, 1, 0, 0, 0, 1, 0, 1, 1, 0, 0, 1, 0, 1, 1, 1, 0, 1],
  [1, 0, 0, 0, 0, 0, 1, 0, 0, 1, 1, 0, 0, 1, 0, 1, 1, 0, 1, 0, 0, 0, 0, 0, 1],
  [1, 1, 1, 1, 1, 1, 1, 0, 1, 0, 1, 0, 1, 0, 1, 0, 1, 0, 1, 1, 1, 1, 1, 1, 1],
  [0, 0, 0, 0, 0, 0, 0, 0, 1, 1, 0, 1, 0, 1, 0, 1, 0, 0, 0, 0, 0, 0, 0, 0, 0],
  [1, 1, 0, 1, 0, 1, 1, 1, 0, 0, 1, 0, 1, 1, 0, 0, 1, 1, 0, 1, 0, 1, 1, 0, 1],
  [0, 0, 1, 0, 1, 0, 0, 1, 1, 0, 1, 0, 0, 1, 1, 0, 0, 1, 1, 0, 1, 0, 0, 1, 0],
  [1, 1, 0, 1, 0, 1, 1, 0, 0, 1, 0, 1, 1, 0, 1, 1, 0, 1, 0, 1, 0, 1, 1, 0, 1],
  [0, 1, 1, 0, 1, 0, 0, 1, 1, 0, 1, 0, 0, 1, 0, 0, 1, 0, 1, 0, 1, 0, 0, 1, 0],
  [1, 0, 0, 1, 0, 1, 1, 0, 1, 1, 0, 1, 1, 0, 1, 1, 0, 1, 0, 0, 1, 1, 0, 1, 1],
  [1, 1, 1, 0, 1, 0, 0, 1, 0, 0, 1, 0, 0, 1, 0, 1, 1, 0, 1, 1, 0, 0, 1, 0, 0],
  [0, 0, 1, 1, 0, 1, 1, 0, 1, 1, 0, 1, 1, 0, 1, 0, 0, 1, 0, 1, 1, 0, 1, 1, 1],
  [1, 0, 0, 0, 1, 0, 1, 1, 0, 0, 1, 0, 1, 1, 0, 1, 1, 0, 1, 0, 0, 1, 0, 0, 1],
  [0, 1, 1, 1, 0, 1, 0, 0, 1, 1, 0, 1, 0, 0, 1, 0, 1, 1, 0, 1, 1, 0, 1, 1, 0],
  [0, 0, 0, 0, 0, 0, 0, 0, 1, 0, 1, 1, 0, 1, 0, 1, 0, 0, 1, 0, 1, 0, 0, 1, 1],
  [1, 1, 1, 1, 1, 1, 1, 0, 0, 1, 0, 0, 1, 1, 0, 1, 1, 0, 1, 0, 1, 1, 0, 1, 0],
  [1, 0, 0, 0, 0, 0, 1, 0, 1, 0, 1, 1, 0, 0, 1, 0, 0, 1, 0, 1, 0, 0, 1, 0, 1],
  [1, 0, 1, 1, 1, 0, 1, 0, 1, 1, 0, 1, 1, 0, 1, 1, 1, 0, 1, 1, 1, 0, 1, 1, 0],
  [1, 0, 1, 1, 1, 0, 1, 0, 0, 0, 1, 0, 0, 1, 0, 0, 1, 1, 0, 0, 1, 1, 0, 0, 1],
  [1, 0, 1, 1, 1, 0, 1, 0, 1, 1, 0, 1, 1, 0, 1, 0, 0, 1, 1, 0, 1, 0, 1, 1, 0],
  [1, 0, 0, 0, 0, 0, 1, 0, 0, 1, 1, 0, 0, 1, 1, 1, 0, 0, 1, 1, 0, 1, 0, 1, 1],
  [1, 1, 1, 1, 1, 1, 1, 0, 1, 0, 0, 1, 1, 0, 1, 0, 1, 1, 0, 1, 1, 0, 1, 0, 1],
];

export function BookingQrCode({
  engineerName = "Certified Engineer",
  heading = "Scan to book with your Certified Engineer",
  description = "Print this on your flyers. Customers who scan it go straight to the booking flow, and the job is offered to you first.",
  captionNotice = "Print-ready, high resolution.",
  className,
}: BookingQrCodeProps) {
  const svgRef = useRef<SVGSVGElement>(null);
  const qrId = useId();

  const slug = engineerName.toLowerCase().replace(/[^a-z0-9]+/g, "-");

  const handleDownloadSvg = () => {
    if (!svgRef.current) return;
    const svgData = new XMLSerializer().serializeToString(svgRef.current);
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

  const handleDownloadPng = () => {
    if (!svgRef.current) return;
    const svgData = new XMLSerializer().serializeToString(svgRef.current);
    const img = new Image();
    const svgBlob = new Blob([svgData], { type: "image/svg+xml;charset=utf-8" });
    const url = URL.createObjectURL(svgBlob);

    img.onload = () => {
      const canvas = document.createElement("canvas");
      // High resolution print size (1024x1024)
      canvas.width = 1024;
      canvas.height = 1024;
      const ctx = canvas.getContext("2d");
      if (ctx) {
        ctx.fillStyle = "#ffffff";
        ctx.fillRect(0, 0, canvas.width, canvas.height);
        ctx.drawImage(img, 64, 64, 896, 896);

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
  };

  return (
    <div
      className={cn(
        "flex flex-col md:flex-row items-start md:items-center gap-6 lg:gap-10",
        className
      )}
    >
      {/* QR Code Container */}
      <div className="bg-white border border-[#edf1f3] rounded-2xl p-4 shadow-xs shrink-0 self-start">
        <svg
          ref={svgRef}
          id={qrId}
          viewBox="0 0 250 250"
          className="w-40 h-40 sm:w-44 sm:h-44 md:w-48 md:h-48 block"
          xmlns="http://www.w3.org/2000/svg"
          aria-label={`QR Code to book with ${engineerName}`}
        >
          <rect width="250" height="250" fill="#ffffff" />
          <g fill="#111113">
            {QR_MATRIX.map((row, rIdx) =>
              row.map((cell, cIdx) =>
                cell === 1 ? (
                  <rect
                    key={`${rIdx}-${cIdx}`}
                    x={cIdx * 10}
                    y={rIdx * 10}
                    width={10}
                    height={10}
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
