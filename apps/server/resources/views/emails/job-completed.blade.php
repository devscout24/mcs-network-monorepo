@extends('emails.layout')

@php
    $customerFirstName = explode(' ', trim($job->booking?->customer_name ?? 'there'))[0];
    $engineerFullName = $job->engineer?->user?->name ?? 'Tom Mitchell';
    $engineerFirstName = explode(' ', trim($engineerFullName))[0];
    $serviceName = $job->booking?->items?->first()?->service?->name ?? 'Habitation Checks';
    $shortAddress = implode(', ', array_filter([$job->booking?->customer_address, $job->booking?->customer_city])) ?: 'Address provided on booking';
    $amountFormatted = number_format((float) ($job->booking?->total_amount ?: 0), 2);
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

@section('title', 'Your service is complete - MCS Network')
@section('preheader', "Hi {$customerFirstName}, {$engineerFullName} has completed your {$serviceName}. Card funds have been captured.")
@section('footer_reason', 'You are receiving this receipt and completion record because your service with MCS Network was finalized.')

@section('content')
    <h1 style="margin: 0 0 16px 0; font-size: 24px; font-weight: 700; color: #111827; line-height: 1.3;">
        Your service is complete
    </h1>

    <p style="margin: 0 0 24px 0; font-size: 14px; line-height: 1.6; color: #374151;">
        Hi {{ $customerFirstName }}, {{ $engineerFullName }} has finished your <strong>{{ $serviceName }}</strong> at {{ $shortAddress }}.
    </p>

    <!-- Details Card -->
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color: #f8fafc; border: 1px solid #e5e7eb; border-radius: 12px; margin: 0 0 24px 0; overflow: hidden;">
        <tr>
            <td style="padding: 20px 24px;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="font-size: 14px; line-height: 1.6;">
                    <tr>
                        <td style="padding: 6px 0; color: #6b7280; width: 35%;">Booking Reference</td>
                        <td style="padding: 6px 0; color: #111827; font-weight: 700; font-family: monospace; text-align: right;">{{ $job->booking?->reference ?? "#JOB-{$job->id}" }}</td>
                    </tr>
                    <tr>
                        <td style="padding: 6px 0; color: #6b7280;">Engineer</td>
                        <td style="padding: 6px 0; color: #111827; font-weight: 600; text-align: right;">{{ $engineerFullName }}</td>
                    </tr>
                    <tr>
                        <td style="padding: 6px 0; color: #6b7280;">Service Completed</td>
                        <td style="padding: 6px 0; color: #111827; font-weight: 600; text-align: right;">{{ $serviceName }}</td>
                    </tr>
                    <tr>
                        <td style="padding: 6px 0; color: #6b7280; border-top: 1px solid #e5e7eb; padding-top: 10px;">Payment Captured</td>
                        <td style="padding: 6px 0; color: #16a34a; font-weight: 700; font-size: 16px; text-align: right; border-top: 1px solid #e5e7eb; padding-top: 10px;">&pound;{{ $amountFormatted }}</td>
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
            Your engineer recorded video evidence during your service. Watch it online using the link{{ $videoItems->count() > 1 ? 's' : '' }} below:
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
            How did {{ $engineerFirstName }} do?
        </div>
        <p style="margin: 0 0 16px 0; font-size: 13px; line-height: 1.5; color: #15803d;">
            Leaving a quick verified review takes under 60 seconds and helps mobile leisure vehicle owners across the UK find trusted specialists.
        </p>
        <a href="{{ $reviewUrl }}" target="_blank" style="display: inline-block; background-color: #16a34a; color: #ffffff; font-size: 14px; font-weight: 600; text-decoration: none; padding: 11px 22px; border-radius: 8px; text-align: center;">
            Leave a Verified Review &rarr;
        </a>
    </div>
    @endif

    <p style="margin: 0 0 16px 0; font-size: 14px; line-height: 1.6; color: #374151;">
        Your official digital inspection certificate has been recorded on your job file. If any advisories or remedial repairs were noted by the engineer, details will be available on your inspection dossier.
    </p>

    <p style="margin: 0; font-size: 13px; line-height: 1.6; color: #6b7280;">
        Thank you for choosing MCS Network. If you need any assistance, reply directly to this email or call {{ \App\Support\Company::phone() }}.
    </p>
@endsection
