@extends('emails.layout')

@php
    $customerFirstName = explode(' ', trim($booking->customer_name ?? 'there'))[0];
    $amountFormatted = number_format((float) ($booking->total_amount ?: 0), 2);
    $primaryService = $booking->items->first()?->service?->name ?? 'Motorhome & Caravan Service';
    $cancelReason = $reason ?? 'Cancelled prior to appointment dispatch';
    $frontendBase = rtrim(config('services.frontend_url'), '/');
@endphp

@section('title', 'Booking Cancelled - MCS Network')
@section('preheader', "Your booking #{$booking->reference} has been cancelled. Any pre-authorization hold has been released.")
@section('footer_reason', 'You are receiving this email regarding your booking cancellation with MCS Network.')

@section('content')
    <h1 style="margin: 0 0 16px 0; font-size: 24px; font-weight: 700; color: #111827; line-height: 1.3;">
        Your booking #{{ $booking->reference }} has been cancelled
    </h1>

    <p style="margin: 0 0 24px 0; font-size: 14px; line-height: 1.6; color: #374151;">
        Hi {{ $customerFirstName }}, this is to confirm that your booking for <strong>{{ $primaryService }}</strong> has been cancelled.
    </p>

    <!-- Pre-Auth Release Box -->
    <div style="background-color: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 12px; padding: 18px 20px; margin-bottom: 24px;">
        <div style="font-size: 14px; font-weight: 700; color: #166534; margin-bottom: 6px;">
            &check; Pre-Authorization Hold Released
        </div>
        <p style="margin: 0; font-size: 13px; line-height: 1.5; color: #15803d;">
            The pre-authorization hold of <strong>&pound;{{ $amountFormatted }}</strong> on your card has been released. No funds were debited from your account. Depending on your bank, temporary holds drop off within 1&ndash;3 business days.
        </p>
    </div>

    <!-- Details Card -->
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color: #f8fafc; border: 1px solid #e5e7eb; border-radius: 12px; margin: 0 0 24px 0; overflow: hidden;">
        <tr>
            <td style="padding: 20px 24px;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="font-size: 14px; line-height: 1.6;">
                    <tr>
                        <td style="padding: 6px 0; color: #6b7280; width: 35%;">Reference</td>
                        <td style="padding: 6px 0; color: #111827; font-weight: 700; font-family: monospace; text-align: right;">{{ $booking->reference }}</td>
                    </tr>
                    <tr>
                        <td style="padding: 6px 0; color: #6b7280;">Service</td>
                        <td style="padding: 6px 0; color: #111827; font-weight: 600; text-align: right;">{{ $primaryService }}</td>
                    </tr>
                    <tr>
                        <td style="padding: 6px 0; color: #6b7280;">Cancellation Reason</td>
                        <td style="padding: 6px 0; color: #4b5563; font-weight: 500; text-align: right;">{{ $cancelReason }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <p style="margin: 0 0 20px 0; font-size: 14px; line-height: 1.6; color: #374151;">
        If you would like to book an appointment for another date, you can start a new booking anytime online.
    </p>

    <div style="margin: 0 0 20px 0;">
        <a href="{{ $frontendBase }}/booking" target="_blank" style="display: inline-block; background-color: #16a34a; color: #ffffff; font-size: 14px; font-weight: 600; text-decoration: none; padding: 12px 24px; border-radius: 8px; text-align: center;">
            Book a New Appointment
        </a>
    </div>

    <p style="margin: 0; font-size: 13px; line-height: 1.6; color: #6b7280;">
        Have questions? Reply directly to this email or call {{ \App\Support\Company::phone() }}.
    </p>
@endsection
