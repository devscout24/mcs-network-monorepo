@extends('emails.layout')

@php
    $booking = $job->booking;
    $customerFirstName = explode(' ', trim($booking->customer_name ?? 'there'))[0];
    $engineerName = $job->engineer?->user?->name ?? 'Your Certified Engineer';
    $reviewUrl = rtrim((string) config('services.frontend_url', 'https://mcsnetwork.co.uk'), '/') . '/review/' . $reviewToken;
    $videoUrl = $proof?->video_url ? (str_starts_with($proof->video_url, 'http') ? $proof->video_url : url($proof->video_url)) : null;
@endphp

@section('title', 'Your repair is complete - MCS Network')
@section('preheader', "Hi {$customerFirstName}, your repair by {$engineerName} has been verified and completed.")
@section('footer_reason', 'You are receiving this completion notification and review link following your repair.')

@section('content')
    <h1 style="margin: 0 0 16px 0; font-size: 24px; font-weight: 700; color: #16a34a; line-height: 1.3;">
        Your repair is complete
    </h1>

    <p style="margin: 0 0 20px 0; font-size: 14px; line-height: 1.6; color: #374151;">
        Hi {{ $customerFirstName }}, <strong>{{ $engineerName }}</strong> has finished your repair. The work and video/photo evidence have been inspected and signed off by senior MCS Network engineers.
    </p>

    <!-- Details Card -->
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color: #f8fafc; border: 1px solid #e5e7eb; border-radius: 12px; margin: 0 0 24px 0; overflow: hidden;">
        <tr>
            <td style="padding: 20px 24px;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="font-size: 14px; line-height: 1.6;">
                    <tr>
                        <td style="padding: 6px 0; color: #6b7280; width: 35%;">Job Reference</td>
                        <td style="padding: 6px 0; color: #16a34a; font-weight: 700; font-family: monospace; font-size: 15px; text-align: right;">{{ $booking?->reference ?? 'MCS-' . $job->id }}</td>
                    </tr>
                    <tr>
                        <td style="padding: 6px 0; color: #6b7280;">Certified Engineer</td>
                        <td style="padding: 6px 0; color: #111827; font-weight: 600; text-align: right;">{{ $engineerName }}</td>
                    </tr>
                    <tr>
                        <td style="padding: 6px 0; color: #6b7280;">Inspection & Sign-off</td>
                        <td style="padding: 6px 0; color: #16a34a; font-weight: 600; text-align: right;">Verified by MCS Senior Team</td>
                    </tr>
                    @if ($videoUrl)
                    <tr>
                        <td style="padding: 6px 0; color: #6b7280;">Job Proof Video</td>
                        <td style="padding: 6px 0; text-align: right;"><a href="{{ $videoUrl }}" style="color: #2563eb; font-weight: 600; text-decoration: underline;">Watch video of job</a></td>
                    </tr>
                    @endif
                </table>
            </td>
        </tr>
    </table>

    <div style="text-align: center; margin: 0 0 24px 0;">
        <h2 style="font-size: 18px; font-weight: 700; color: #111827; margin: 0 0 10px 0;">How did {{ $engineerName }} do?</h2>
        <p style="font-size: 14px; color: #6b7280; margin: 0 0 16px 0;">Please take 30 seconds to share your feedback. No account or login required.</p>
        <a href="{{ $reviewUrl }}" style="display: inline-block; background-color: #16a34a; color: #ffffff; font-size: 16px; font-weight: 700; text-decoration: none; padding: 14px 32px; border-radius: 10px;">
            Leave a review
        </a>
    </div>
@endsection

