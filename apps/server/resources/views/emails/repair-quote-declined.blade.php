@extends('emails.layout')

@php
    $job = $quote->job;
    $booking = $job?->booking;
    $customerName = $booking?->customer_name ?? 'The customer';
    $engineerFirstName = explode(' ', trim($job?->engineer?->user?->name ?? 'Engineer'))[0];
    $builderUrl = rtrim((string) config('services.frontend_url', 'https://mcsnetwork.co.uk'), '/') . '/dashboard/jobs/' . $job->id . '/repair-quote';
@endphp

@section('title', 'The customer declined your quote - MCS Network')
@section('preheader', "{$customerName} declined quote {$quote->quote_reference}.")
@section('footer_reason', 'You are receiving this email as the assigned certified engineer for this job.')

@section('content')
    <h1 style="margin: 0 0 16px 0; font-size: 24px; font-weight: 700; color: #dc2626; line-height: 1.3;">
        The customer declined your quote
    </h1>

    <p style="margin: 0 0 20px 0; font-size: 14px; line-height: 1.6; color: #374151;">
        Hi {{ $engineerFirstName }}, <strong>{{ $customerName }}</strong> has declined quote <strong>{{ $quote->quote_reference }}</strong>.
    </p>

    @if ($quote->customer_declined_reason)
        <div style="background-color: #fef2f2; border-left: 4px solid #ef4444; padding: 14px 16px; border-radius: 4px; margin-bottom: 24px;">
            <p style="margin: 0 0 4px 0; font-size: 12px; font-weight: 700; color: #991b1b; text-transform: uppercase;">Customer's Reason</p>
            <p style="margin: 0; font-size: 14px; color: #7f1d1d; font-style: italic;">
                "{{ $quote->customer_declined_reason }}"
            </p>
        </div>
    @endif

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
                        <td style="padding: 6px 0; color: #6b7280;">Quote Ref</td>
                        <td style="padding: 6px 0; color: #dc2626; font-weight: 600; text-align: right;">{{ $quote->quote_reference }}</td>
                    </tr>
                    <tr>
                        <td style="padding: 6px 0; color: #6b7280;">Quote Total</td>
                        <td style="padding: 6px 0; color: #111827; font-weight: 700; text-align: right;">£{{ number_format((float) $quote->total_amount, 2) }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin: 0 0 24px 0;">
        <tr>
            <td align="center">
                <a href="{{ $builderUrl }}" style="display: inline-block; background-color: #16a34a; color: #ffffff; font-size: 16px; font-weight: 700; text-decoration: none; padding: 14px 32px; border-radius: 10px;">
                    Edit as version 2
                </a>
            </td>
        </tr>
    </table>

    <p style="margin: 0; font-size: 13px; color: #6b7280; line-height: 1.5; text-align: center;">
        You can talk to the customer, adjust the parts or labour hours, and send version 2. The job remains active in your dashboard.
    </p>
@endsection

