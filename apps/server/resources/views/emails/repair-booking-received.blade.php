@extends('emails.layout')

@php
    $customerFirstName = explode(' ', trim($booking->customer_name ?? 'there'))[0];
    $dateStr = $booking->preferred_date ? $booking->preferred_date->format('D j M Y') : 'Date to be confirmed';
    $slotStr = $booking->preferred_time_slot ?? '08:00 – 12:00';
    $locationStr = implode(', ', array_filter([$booking->customer_address, $booking->customer_city, $booking->customer_postcode])) ?: 'Location provided on booking';
@endphp

@section('title', 'We have your repair booking - MCS Network')
@section('preheader', "Hi {$customerFirstName}, your repair booking is safely received. Reference: {$booking->reference}")
@section('footer_reason', 'You are receiving this email because you booked a repair assessment with MCS Network.')

@section('content')
    <h1 style="margin: 0 0 16px 0; font-size: 24px; font-weight: 700; color: #111827; line-height: 1.3;">
        We have your repair booking
    </h1>

    <p style="margin: 0 0 20px 0; font-size: 14px; line-height: 1.6; color: #374151;">
        Hi {{ $customerFirstName }}, we have received your repair request. An engineer will visit your vehicle to inspect the fault.
    </p>

    <!-- Details Card -->
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color: #f8fafc; border: 1px solid #e5e7eb; border-radius: 12px; margin: 0 0 24px 0; overflow: hidden;">
        <tr>
            <td style="padding: 20px 24px;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="font-size: 14px; line-height: 1.6;">
                    <tr>
                        <td style="padding: 6px 0; color: #6b7280; width: 35%;">Booking Reference</td>
                        <td style="padding: 6px 0; color: #16a34a; font-weight: 700; font-family: monospace; font-size: 15px; text-align: right;">{{ $booking->reference }}</td>
                    </tr>
                    <tr>
                        <td style="padding: 6px 0; color: #6b7280;">Service</td>
                        <td style="padding: 6px 0; color: #111827; font-weight: 600; text-align: right;">Repairs Assessment</td>
                    </tr>
                    <tr>
                        <td style="padding: 6px 0; color: #6b7280;">Requested Visit Date</td>
                        <td style="padding: 6px 0; color: #111827; font-weight: 600; text-align: right;">{{ $dateStr }} ({{ $slotStr }})</td>
                    </tr>
                    <tr>
                        <td style="padding: 6px 0; color: #6b7280;">Assigned Engineer</td>
                        <td style="padding: 6px 0; color: #d97706; font-weight: 600; text-align: right;">Being confirmed</td>
                    </tr>
                    <tr>
                        <td style="padding: 6px 0; color: #6b7280;">Call-out Charge</td>
                        <td style="padding: 6px 0; color: #111827; font-weight: 700; text-align: right;">£75.00 (Paid)</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <div style="background-color: #f0fdf4; border-left: 4px solid #16a34a; padding: 14px 16px; border-radius: 4px; margin-bottom: 24px;">
        <p style="margin: 0; font-size: 13px; color: #166534; line-height: 1.5;">
            <strong>What happens next:</strong> We are assigning a local certified mobile engineer. Once confirmed, you will receive an email with their name. No repair price is charged until the engineer inspects the vehicle and sends your quote.
        </p>
    </div>
@endsection

