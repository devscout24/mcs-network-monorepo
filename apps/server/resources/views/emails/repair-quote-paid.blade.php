@extends('emails.layout')

@php
    $job = $quote->job;
    $booking = $job?->booking;
    $engineerFirstName = explode(' ', trim($job?->engineer?->user?->name ?? 'Engineer'))[0];
    $customerName = $booking?->customer_name ?? 'Customer';
    $bookUrl = rtrim((string) config('services.frontend_url', 'https://mcsnetwork.co.uk'), '/') . '/dashboard/jobs/' . $job->id . '/book-repair';
@endphp

@section('title', 'Your quote was paid - MCS Network')
@section('preheader', "Great news: {$customerName} accepted and paid quote {$quote->quote_reference}. Book the repair appointment now.")
@section('footer_reason', 'You are receiving this notification as the assigned certified engineer for this repair job.')

@section('content')
    <h1 style="margin: 0 0 16px 0; font-size: 24px; font-weight: 700; color: #16a34a; line-height: 1.3;">
        Your quote was paid: book the repair
    </h1>

    <p style="margin: 0 0 20px 0; font-size: 14px; line-height: 1.6; color: #374151;">
        Hi {{ $engineerFirstName }}, <strong>{{ $customerName }}</strong> has accepted quote <strong>{{ $quote->quote_reference }}</strong> and paid £{{ number_format((float) $quote->total_amount, 2) }} into MCS Network.
    </p>

    <!-- Details Card -->
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color: #f8fafc; border: 1px solid #e5e7eb; border-radius: 12px; margin: 0 0 24px 0; overflow: hidden;">
        <tr>
            <td style="padding: 20px 24px;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="font-size: 14px; line-height: 1.6;">
                    <tr>
                        <td style="padding: 6px 0; color: #6b7280; width: 35%;">Job Reference</td>
                        <td style="padding: 6px 0; color: #111827; font-weight: 700; font-family: monospace; font-size: 15px; text-align: right;">{{ $booking?->reference ?? 'MCS-' . $job->id }}</td>
                    </tr>
                    <tr>
                        <td style="padding: 6px 0; color: #6b7280;">Vehicle</td>
                        <td style="padding: 6px 0; color: #111827; font-weight: 600; text-align: right;">{{ $booking?->vehicle?->make }} {{ $booking?->vehicle?->model }}</td>
                    </tr>
                    <tr>
                        <td style="padding: 6px 0; color: #6b7280;">Customer</td>
                        <td style="padding: 6px 0; color: #111827; font-weight: 600; text-align: right;">{{ $customerName }}</td>
                    </tr>
                    <tr>
                        <td style="padding: 6px 0; color: #6b7280;">Your Earnings on this Job</td>
                        <td style="padding: 6px 0; color: #16a34a; font-weight: 700; font-size: 18px; text-align: right;">£{{ number_format((float) $quote->engineer_earnings, 2) }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin: 0 0 24px 0;">
        <tr>
            <td align="center">
                <a href="{{ $bookUrl }}" style="display: inline-block; background-color: #16a34a; color: #ffffff; font-size: 16px; font-weight: 700; text-decoration: none; padding: 14px 32px; border-radius: 10px;">
                    Book the repair
                </a>
            </td>
        </tr>
    </table>

    <div style="background-color: #f3f4f6; padding: 14px 16px; border-radius: 8px; margin-bottom: 20px;">
        <p style="margin: 0; font-size: 13px; color: #4b5563; line-height: 1.5; text-align: center;">
            The customer is waiting to hear from you. Your £{{ number_format((float) $quote->engineer_earnings, 2) }} earnings are held securely in your job pot and will be released upon MCS Network sign-off.
        </p>
    </div>
@endsection

