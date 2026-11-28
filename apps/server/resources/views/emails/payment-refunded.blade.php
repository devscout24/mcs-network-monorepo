@extends('emails.layout')

@php
    $customerFirstName = explode(' ', trim($booking->customer_name ?? 'there'))[0];
    $formattedRefund = number_format($refundAmount, 2);
    $primaryService = $booking->items->first()?->service?->name ?? 'Motorhome & Caravan Service';
    $reasonText = $reason ?? 'Administrative adjustment / cancellation';
@endphp

@section('title', 'Refund Processed - MCS Network')
@section('preheader', "A refund of £{$formattedRefund} has been processed for booking #{$booking->reference}.")
@section('footer_reason', 'You are receiving this email because a refund was issued on your MCS Network booking.')

@section('content')
    <div style="display: inline-block; padding: 4px 12px; background-color: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 9999px; color: #16a34a; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 16px;">
        Refund Processed
    </div>

    <h1 style="margin: 0 0 16px 0; font-size: 24px; font-weight: 700; color: #111827; line-height: 1.3;">
        A refund of &pound;{{ $formattedRefund }} has been issued
    </h1>

    <p style="margin: 0 0 20px 0; font-size: 14px; line-height: 1.6; color: #374151;">
        Hi {{ $customerFirstName }}, a refund has been issued back to your original payment card for booking <strong>#{{ $booking->reference }}</strong> ({{ $primaryService }}).
    </p>

    <!-- Processing Notice Box -->
    <div style="background-color: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 16px 20px; margin-bottom: 24px;">
        <div style="font-size: 13px; font-weight: 700; color: #0f172a; margin-bottom: 4px;">
            Processing Timeline
        </div>
        <p style="margin: 0; font-size: 13px; line-height: 1.5; color: #475569;">
            Stripe has submitted the refund to your bank or card issuer. You should see the credit on your bank statement within <strong>5 to 10 business days</strong>.
        </p>
    </div>

    <!-- Summary Details Table -->
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color: #f8fafc; border: 1px solid #e5e7eb; border-radius: 12px; margin: 0 0 24px 0; overflow: hidden;">
        <tr>
            <td style="padding: 20px 24px;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="font-size: 14px; line-height: 1.6;">
                    <tr>
                        <td style="padding: 6px 0; color: #6b7280; width: 40%;">Booking Reference</td>
                        <td style="padding: 6px 0; color: #111827; font-weight: 700; font-family: monospace; text-align: right;">{{ $booking->reference }}</td>
                    </tr>
                    <tr>
                        <td style="padding: 6px 0; color: #6b7280;">Service</td>
                        <td style="padding: 6px 0; color: #111827; font-weight: 600; text-align: right;">{{ $primaryService }}</td>
                    </tr>
                    <tr>
                        <td style="padding: 6px 0; color: #6b7280;">Reason</td>
                        <td style="padding: 6px 0; color: #374151; font-weight: 500; text-align: right;">{{ $reasonText }}</td>
                    </tr>
                    <tr>
                        <td style="padding: 6px 0; color: #6b7280; border-top: 1px solid #e5e7eb; padding-top: 10px;">Refund Amount</td>
                        <td style="padding: 6px 0; color: #16a34a; font-weight: 700; font-size: 16px; text-align: right; border-top: 1px solid #e5e7eb; padding-top: 10px;">&pound;{{ $formattedRefund }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <p style="margin: 0; font-size: 13px; line-height: 1.6; color: #6b7280;">
        If you have any questions regarding this refund, please reply to this email or call {{ \App\Support\Company::phone() }}.
    </p>
@endsection
