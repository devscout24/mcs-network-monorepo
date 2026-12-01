@extends('emails.layout')

@php
    $booking = $quote->job?->booking;
    $customerFirstName = explode(' ', trim($booking->customer_name ?? 'there'))[0];
    $engineerName = $quote->job?->engineer?->user?->name ?? 'Your Certified Engineer';
    $invoiceUrl = rtrim((string) config('services.frontend_url', 'https://mcsnetwork.co.uk'), '/') . '/quote/' . $quote->token . '/invoice';
@endphp

@section('title', 'Payment received - MCS Network')
@section('preheader', "Hi {$customerFirstName}, your payment of £" . number_format((float) $quote->total_amount, 2) . " has been received.")
@section('footer_reason', 'You are receiving this receipt because your payment was successfully processed.')

@section('content')
    <h1 style="margin: 0 0 16px 0; font-size: 24px; font-weight: 700; color: #16a34a; line-height: 1.3;">
        Payment received, thank you
    </h1>

    <p style="margin: 0 0 20px 0; font-size: 14px; line-height: 1.6; color: #374151;">
        Hi {{ $customerFirstName }}, we have received your payment for repair quote <strong>{{ $quote->quote_reference }}</strong>.
    </p>

    <!-- Details Card -->
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color: #f8fafc; border: 1px solid #e5e7eb; border-radius: 12px; margin: 0 0 24px 0; overflow: hidden;">
        <tr>
            <td style="padding: 20px 24px;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="font-size: 14px; line-height: 1.6;">
                    <tr>
                        <td style="padding: 6px 0; color: #6b7280; width: 35%;">Invoice Number</td>
                        <td style="padding: 6px 0; color: #16a34a; font-weight: 700; font-family: monospace; font-size: 15px; text-align: right;">{{ $quote->invoice_reference }}</td>
                    </tr>
                    <tr>
                        <td style="padding: 6px 0; color: #6b7280;">Quote Reference</td>
                        <td style="padding: 6px 0; color: #111827; font-weight: 600; text-align: right;">{{ $quote->quote_reference }}</td>
                    </tr>
                    <tr>
                        <td style="padding: 6px 0; color: #6b7280;">VAT (20%)</td>
                        <td style="padding: 6px 0; color: #111827; font-weight: 600; text-align: right;">£{{ number_format((float) $quote->vat_amount, 2) }}</td>
                    </tr>
                    <tr>
                        <td style="padding: 6px 0; color: #6b7280;">Total Paid</td>
                        <td style="padding: 6px 0; color: #16a34a; font-weight: 700; font-size: 18px; text-align: right;">£{{ number_format((float) $quote->total_amount, 2) }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin: 0 0 24px 0;">
        <tr>
            <td align="center">
                <a href="{{ $invoiceUrl }}" style="display: inline-block; background-color: #16a34a; color: #ffffff; font-size: 16px; font-weight: 700; text-decoration: none; padding: 14px 32px; border-radius: 10px;">
                    View your invoice online
                </a>
            </td>
        </tr>
    </table>

    <div style="background-color: #f0fdf4; border-left: 4px solid #16a34a; padding: 14px 16px; border-radius: 4px; margin-bottom: 20px;">
        <p style="margin: 0; font-size: 13px; color: #166534; line-height: 1.5;">
            <strong>Next steps:</strong> MCS Network has ordered your required parts. {{ $engineerName }} will contact you with the repair appointment date and time window.
        </p>
    </div>
@endsection

