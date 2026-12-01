<?php

namespace App\Mail;

use App\Models\Job;
use App\Models\Review;
use App\Services\InspectionPdfService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class InspectionReportSharedMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public Job $job,
        public ?string $customNotes = null,
        public ?Review $review = null
    ) {
        $this->job->loadMissing(['booking.items.service', 'booking.vehicle', 'engineer.user', 'inspection.form', 'photos']);
    }

    public function envelope(): Envelope
    {
        $ref = $this->job->booking?->reference ?? 'JOB-' . str_pad((string) $this->job->id, 5, '0', STR_PAD_LEFT);

        return new Envelope(
            subject: "Your Vehicle Inspection Report is Ready - [{$ref}]",
        );
    }

    public function content(): Content
    {
        $frontendUrl = rtrim((string) (config('services.frontend_url') ?: env('FRONTEND_URL', 'http://localhost:3000')), '/');
        $reviewUrl = $this->review ? "{$frontendUrl}/review/{$this->review->token}" : null;

        return new Content(
            view: 'emails.inspection-report-shared',
            with: [
                'reviewUrl' => $reviewUrl,
                'customNotes' => $this->customNotes,
            ]
        );
    }

    public function attachments(): array
    {
        if ($this->job->inspection) {
            $ref = $this->job->booking?->reference ?? 'JOB-' . str_pad((string) $this->job->id, 5, '0', STR_PAD_LEFT);
            $filename = "MCS_Inspection_Report_{$ref}.pdf";

            // 1. If PDF already persisted to disk, attach directly from storage
            $pdfPath = $this->job->inspection->pdf_path;
            if ($pdfPath && Storage::disk('public')->exists($pdfPath)) {
                return [
                    Attachment::fromStorageDisk('public', $pdfPath)
                        ->as($filename)
                        ->withMime('application/pdf'),
                ];
            }

            // 2. Otherwise generate in-memory fallback
            try {
                $pdfService = app(InspectionPdfService::class);
                $binary = $pdfService->outputPdf($this->job->inspection);
                return [
                    Attachment::fromData(fn () => $binary, $filename)
                        ->withMime('application/pdf'),
                ];
            } catch (\Throwable $e) {
                Log::error("Failed generating inspection PDF for shared mail: " . $e->getMessage());
            }
        }

        return [];
    }
}

