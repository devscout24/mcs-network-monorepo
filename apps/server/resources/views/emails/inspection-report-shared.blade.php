@extends('emails.layout')

@php
    $customerFirstName = explode(' ', trim($job->booking?->customer_name ?? 'there'))[0];
    $engineerFullName = $job->engineer?->user?->name ?? 'Tom Mitchell';
    $serviceName = $job->booking?->items?->first()?->service?->name ?? 'Mobile Habitation Inspection';
    $ref = $job->booking?->reference ?? 'JOB-' . str_pad((string) $job->id, 5, '0', STR_PAD_LEFT);
    $vehicle = $job->booking?->vehicle;
    $vehicleStr = $vehicle ? trim("{$vehicle->make} {$vehicle->model} " . ($vehicle->registration_number ? "({$vehicle->registration_number})" : "")) : 'Leisure Vehicle';
    $videoItems = ($job->photos ?? collect())
        ->filter(fn ($photo) => ($photo->media_type === 'video') || preg_match('/\.(mp4|mov|webm|m4v|avi)$/i', (string) $photo->photo_url))
        ->map(function ($photo, $idx) {
            $rawUrl = (string) $photo->photo_url;
            return [
                'url' => str_starts_with($rawUrl, 'http') ? $rawUrl : url($rawUrl),
                'label' => $photo->caption ?: 'Watch Inspection Video' . ($idx > 0 ? ' #' . ($idx + 1) : ''),
            ];
        })
        ->values();
@endphp

@section('title', 'Your Inspection Report is Attached - MCS Network')
@section('preheader', "Official inspection report for {$serviceName} (Ref: {$ref}) is attached as a PDF.")
@section('footer_reason', 'You are receiving this official report regarding your completed service with MCS Network.')

@section('content')
    <h1 style="margin: 0 0 16px 0; font-size: 24px; font-weight: 700; color: #111827; line-height: 1.3;">
        Your inspection report is attached
    </h1>

    <p style="margin: 0 0 24px 0; font-size: 14px; line-height: 1.6; color: #374151;">
        Hi {{ $customerFirstName }}, your official certified inspection certificate for <strong>{{ $serviceName }}</strong> has been finalized and is attached to this email as a PDF document.
    </p>

    @if(!empty($customNotes))
        <!-- Custom Notes from Dispatch -->
        <div style="background-color: #f0fdf4; border: 1px solid #bbf7d0; border-left: 4px solid #16a34a; border-radius: 8px; padding: 16px 18px; margin-bottom: 24px;">
            <div style="font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; color: #15803d; margin-bottom: 4px;">
                Message from MCS Operations:
            </div>
            <div style="font-size: 14px; line-height: 1.5; color: #166534;">
                {!! nl2br(e($customNotes)) !!}
            </div>
        </div>
    @endif

    <!-- Details Card -->
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color: #f8fafc; border: 1px solid #e5e7eb; border-radius: 12px; margin: 0 0 24px 0; overflow: hidden;">
        <tr>
            <td style="padding: 20px 24px;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="font-size: 14px; line-height: 1.6;">
                    <tr>
                        <td style="padding: 6px 0; color: #6b7280; width: 35%;">Reference</td>
                        <td style="padding: 6px 0; color: #111827; font-weight: 700; font-family: monospace; text-align: right;">{{ $ref }}</td>
                    </tr>
                    <tr>
                        <td style="padding: 6px 0; color: #6b7280;">Service</td>
                        <td style="padding: 6px 0; color: #111827; font-weight: 600; text-align: right;">{{ $serviceName }}</td>
                    </tr>
                    <tr>
                        <td style="padding: 6px 0; color: #6b7280;">Vehicle</td>
                        <td style="padding: 6px 0; color: #111827; font-weight: 600; text-align: right;">{{ $vehicleStr }}</td>
                    </tr>
                    <tr>
                        <td style="padding: 6px 0; color: #6b7280;">Inspecting Engineer</td>
                        <td style="padding: 6px 0; color: #111827; font-weight: 600; text-align: right;">{{ $engineerFullName }}</td>
                    </tr>
                    <tr>
                        <td style="padding: 6px 0; color: #6b7280;">Attachment</td>
                        <td style="padding: 6px 0; color: #16a34a; font-weight: 600; text-align: right;">MCS_Inspection_Report_{{ $ref }}.pdf</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    @if($videoItems->isNotEmpty())
    <!-- Inspection Video Walk-through -->
    <div style="background-color: #eff6ff; border: 1px solid #bfdbfe; border-radius: 12px; padding: 20px; margin-bottom: 24px;">
        <div style="font-size: 15px; font-weight: 700; color: #1e3a8a; margin-bottom: 6px;">
            Inspection Video Walk-through
        </div>
        <p style="margin: 0 0 14px 0; font-size: 13px; line-height: 1.5; color: #1e40af;">
            Your engineer recorded video evidence during your inspection. Watch it online using the link{{ $videoItems->count() > 1 ? 's' : '' }} below:
        </p>
        @foreach($videoItems as $video)
            <div style="margin-bottom: 8px;">
                <a href="{{ $video['url'] }}" target="_blank" style="display: inline-block; background-color: #2563eb; color: #ffffff; font-size: 13px; font-weight: 600; text-decoration: none; padding: 10px 18px; border-radius: 8px;">
                    &#9654; {{ $video['label'] }}
                </a>
            </div>
        @endforeach
    </div>
    @endif

    <!-- Review Section -->
    @if(!empty($reviewUrl))
    <div style="background-color: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 12px; padding: 20px; margin-bottom: 24px;">
        <div style="font-size: 15px; font-weight: 700; color: #166534; margin-bottom: 6px;">
            How did your engineer do?
        </div>
        <p style="margin: 0 0 16px 0; font-size: 13px; line-height: 1.5; color: #15803d;">
            Leaving a quick verified review helps motorhome and caravan owners across the UK find trusted specialists.
        </p>
        <a href="{{ $reviewUrl }}" target="_blank" style="display: inline-block; background-color: #16a34a; color: #ffffff; font-size: 14px; font-weight: 600; text-decoration: none; padding: 11px 22px; border-radius: 8px; text-align: center;">
            Leave a Verified Review &rarr;
        </a>
    </div>
    @endif

    <p style="margin: 0 0 16px 0; font-size: 14px; line-height: 1.6; color: #374151;">
        Please retain the attached PDF certificate for your leisure vehicle servicing records and warranty compliance.
    </p>

    <p style="margin: 0; font-size: 13px; line-height: 1.6; color: #6b7280;">
        If you have any questions regarding your inspection findings, reply directly to this email or call {{ \App\Support\Company::phone() }}.
    </p>
@endsection
