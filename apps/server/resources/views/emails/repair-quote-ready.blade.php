@extends('emails.layout')

@php
    $booking = $quote->job?->booking;
    $customerFirstName = explode(' ', trim($booking->customer_name ?? 'there'))[0];
    $engineerName = $quote->job?->engineer?->user?->name ?? 'Your Certified Engineer';
    $validUntilStr = $quote->valid_until ? $quote->valid_until->format('d M Y') : date('d M Y', strtotime('+30 days'));
    $quoteUrl = rtrim((string) config('services.frontend_url', 'https://mcsnetwork.co.uk'), '/') . '/quote/' . $quote->token;
@endphp

@section('title', 'Your repair quote is ready - MCS Network')
@section('preheader', "Hi {$customerFirstName}, {$engineerName} has prepared your repair quote {$quote->quote_reference}.")
@section('footer_reason', 'You are receiving this email because a repair quote was prepared for your leisure vehicle.')

@section('content')
    <h1 style="margin: 0 0 16px 0; font-size: 24px; font-weight: 700; color: #111827; line-height: 1.3;">
        Your repair quote is ready
    </h1>

    <p style="margin: 0 0 20px 0; font-size: 14px; line-height: 1.6; color: #374151;">
        Hi {{ $customerFirstName }}, <strong>{{ $engineerName }}</strong> has inspected your vehicle and prepared an itemized quote for your repair.
    </p>

    <!-- Details Card -->
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color: #f8fafc; border: 1px solid #e5e7eb; border-radius: 12px; margin: 0 0 24px 0; overflow: hidden;">
        <tr>
            <td style="padding: 20px 24px;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="font-size: 14px; line-height: 1.6;">
                    <tr>
                        <td style="padding: 6px 0; color: #6b7280; width: 35%;">Quote Reference</td>
                        <td style="padding: 6px 0; color: #16a34a; font-weight: 700; font-family: monospace; font-size: 15px; text-align: right;">{{ $quote->quote_reference }}</td>
                    </tr>
                    <tr>
                        <td style="padding: 6px 0; color: #6b7280;">Prepared By</td>
                        <td style="padding: 6px 0; color: #111827; font-weight: 600; text-align: right;">{{ $engineerName }}</td>
                    </tr>
                    <tr>
                        <td style="padding: 6px 0; color: #6b7280;">Valid Until</td>
                        <td style="padding: 6px 0; color: #111827; font-weight: 600; text-align: right;">{{ $validUntilStr }} (30 days)</td>
                    </tr>
                    <tr>
                        <td style="padding: 6px 0; color: #6b7280;">Total (inc. VAT)</td>
                        <td style="padding: 6px 0; color: #111827; font-weight: 700; font-size: 18px; text-align: right;">£{{ number_format((float) $quote->total_amount, 2) }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <!-- Call to action button -->
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin: 0 0 24px 0;">
        <tr>
            <td align="center">
                <a href="{{ $quoteUrl }}" style="display: inline-block; background-color: #16a34a; color: #ffffff; font-size: 16px; font-weight: 700; text-decoration: none; padding: 14px 32px; border-radius: 10px; box-shadow: 0 2px 4px rgba(22, 163, 74, 0.2);">
                    View your quote
                </a>
            </td>
        </tr>
    </table>

    <div style="background-color: #f3f4f6; padding: 14px 16px; border-radius: 8px; margin-bottom: 20px;">
        <p style="margin: 0; font-size: 13px; color: #4b5563; line-height: 1.5; text-align: center;">
            No account or sign-in needed. Click the button above to view the full breakdown, accept & pay, or decline the quote.
        </p>
    </div>
@endsection

