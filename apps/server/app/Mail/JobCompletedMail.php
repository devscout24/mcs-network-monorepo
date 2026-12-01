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

class JobCompletedMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public Job $job,
        public ?Review $review = null
    ) {
        $this->job->loadMissing(['booking.items.service', 'booking.vehicle', 'engineer.user', 'inspection', 'photos']);
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Your Service Inspection Report is Ready - [{$this->job->booking->reference}]",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.job-completed',
            with: [
                'reviewUrl' => $this->review 
                    ? config('services.frontend_url', 'http://localhost:3000') . '/review/' . $this->review->token
                    : null,
            ]
        );
    }

    public function attachments(): array
    {
        if ($this->job->inspection) {
            $ref = $this->job->booking->reference ?? 'JOB-' . str_pad((string) $this->job->id, 5, '0', STR_PAD_LEFT);
            $filename = "MCS_Inspection_Report_{$ref}.pdf";

            // 1. If PDF already persisted to disk, attach directly from storage
            $pdfPath = $this->job->inspection->pdf_path;
            if ($pdfPath && \Illuminate\Support\Facades\Storage::disk('public')->exists($pdfPath)) {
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
                Log::error("Failed generating inspection PDF for mail: " . $e->getMessage());
            }
        }

        return [];
    }
}
