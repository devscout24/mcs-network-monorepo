@extends('emails.layout')

@php
    $customerFirstName = explode(' ', trim($booking->customer_name ?? 'there'))[0];
    $formattedTotal = number_format($booking->total_amount ?: 0.00, 2);
    $primaryService = $booking->items->first()?->service?->name ?? 'Motorhome & Caravan Service';
    $err = $errorMessage ?? 'Your bank or card issuer declined the pre-authorization hold request.';
    $frontendUrl = rtrim(config('services.frontend_url'), '/');
@endphp

@section('title', 'Action Required: Pre-Authorization Failed - MCS Network')
@section('preheader', "We were unable to pre-authorize the payment hold for booking #{$booking->reference}.")
@section('footer_reason', 'You are receiving this email regarding your leisure vehicle service booking on MCS Network.')

@section('content')
    <div style="display: inline-block; padding: 4px 12px; background-color: #fef2f2; border: 1px solid #fecaca; border-radius: 9999px; color: #dc2626; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 16px;">
        Action Required
    </div>

    <h1 style="margin: 0 0 16px 0; font-size: 24px; font-weight: 700; color: #111827; line-height: 1.3;">
        Card pre-authorization was unsuccessful
    </h1>

    <p style="margin: 0 0 20px 0; font-size: 14px; line-height: 1.6; color: #374151;">
        Hi {{ $customerFirstName }}, we were unable to place the temporary pre-authorization hold of <strong>&pound;{{ $formattedTotal }}</strong> for booking <strong>#{{ $booking->reference }}</strong> ({{ $primaryService }}).
    </p>

    <!-- Error Callout Box -->
    <div style="background-color: #fff1f2; border: 1px solid #fecdd3; border-radius: 12px; padding: 16px 20px; margin-bottom: 24px;">
        <div style="font-size: 13px; font-weight: 700; color: #be123c; margin-bottom: 4px;">
            Decline Reason
        </div>
        <p style="margin: 0; font-size: 13px; line-height: 1.5; color: #9f1239;">
            {{ $err }}
        </p>
    </div>

    <!-- Booking Summary Card -->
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
                        <td style="padding: 6px 0; color: #6b7280; border-top: 1px solid #e5e7eb; padding-top: 10px;">Pre-Auth Amount</td>
                        <td style="padding: 6px 0; color: #dc2626; font-weight: 700; font-size: 15px; text-align: right; border-top: 1px solid #e5e7eb; padding-top: 10px;">&pound;{{ $formattedTotal }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <p style="margin: 0 0 24px 0; font-size: 14px; line-height: 1.6; color: #374151;">
        Your appointment is currently on hold. To secure your mobile engineer visit, please restart checkout with an alternative payment method.
    </p>

    <div style="margin: 0 0 24px 0;">
        <a href="{{ $frontendUrl }}/booking" target="_blank" style="display: inline-block; background-color: #16a34a; color: #ffffff; font-size: 14px; font-weight: 600; text-decoration: none; padding: 12px 24px; border-radius: 8px; text-align: center;">
            Retry Booking Checkout
        </a>
    </div>

    <p style="margin: 0; font-size: 13px; line-height: 1.6; color: #6b7280;">
        If you need assistance with this booking, please reply to this email or call {{ \App\Support\Company::phone() }}.
    </p>
@endsection
