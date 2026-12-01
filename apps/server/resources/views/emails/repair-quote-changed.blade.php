@extends('emails.layout')

@php
    $booking = $quote->job?->booking;
    $customerFirstName = explode(' ', trim($booking->customer_name ?? 'there'))[0];
    $engineerName = $quote->job?->engineer?->user?->name ?? 'Your Certified Engineer';
    $quoteUrl = rtrim((string) config('services.frontend_url', 'https://mcsnetwork.co.uk'), '/') . '/quote/' . $quote->token;
@endphp

@section('title', 'Your repair quote has changed - MCS Network')
@section('preheader', "Hi {$customerFirstName}, {$engineerName} has updated your repair quote to {$quote->quote_reference}.")
@section('footer_reason', 'You are receiving this email because an updated repair quote was prepared for you.')

@section('content')
    <h1 style="margin: 0 0 16px 0; font-size: 24px; font-weight: 700; color: #111827; line-height: 1.3;">
        Your repair quote has changed
    </h1>

    <p style="margin: 0 0 20px 0; font-size: 14px; line-height: 1.6; color: #374151;">
        Hi {{ $customerFirstName }}, <strong>{{ $engineerName }}</strong> has revised your repair quote. The previous version is no longer valid.
    </p>

    <!-- Details Card -->
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color: #f8fafc; border: 1px solid #e5e7eb; border-radius: 12px; margin: 0 0 24px 0; overflow: hidden;">
        <tr>
            <td style="padding: 20px 24px;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="font-size: 14px; line-height: 1.6;">
                    <tr>
                        <td style="padding: 6px 0; color: #6b7280; width: 35%;">New Quote Ref</td>
                        <td style="padding: 6px 0; color: #16a34a; font-weight: 700; font-family: monospace; font-size: 15px; text-align: right;">{{ $quote->quote_reference }} (version {{ $quote->version }})</td>
                    </tr>
                    <tr>
                        <td style="padding: 6px 0; color: #6b7280;">Prepared By</td>
                        <td style="padding: 6px 0; color: #111827; font-weight: 600; text-align: right;">{{ $engineerName }}</td>
                    </tr>
                    <tr>
                        <td style="padding: 6px 0; color: #6b7280;">New Total (inc. VAT)</td>
                        <td style="padding: 6px 0; color: #111827; font-weight: 700; font-size: 18px; text-align: right;">£{{ number_format((float) $quote->total_amount, 2) }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin: 0 0 24px 0;">
        <tr>
            <td align="center">
                <a href="{{ $quoteUrl }}" style="display: inline-block; background-color: #16a34a; color: #ffffff; font-size: 16px; font-weight: 700; text-decoration: none; padding: 14px 32px; border-radius: 10px;">
                    View the new quote
                </a>
            </td>
        </tr>
    </table>

    <p style="margin: 0; font-size: 13px; color: #6b7280; line-height: 1.5; text-align: center;">
        Please review the updated quote. You can accept and pay online or decline if further adjustments are needed.
    </p>
@endsection

