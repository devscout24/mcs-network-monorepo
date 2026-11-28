@extends('emails.layout')

@php
    $customerFirstName = explode(' ', trim($booking->customer_name ?? 'there'))[0];
    $engineerName = $engineer->user?->name ?? 'Your Certified Engineer';
    $dateStr = $booking->preferred_date ? $booking->preferred_date->format('D j M Y') : 'Date to be confirmed';
    $slotStr = $booking->preferred_time_slot ?? '08:00 – 12:00';
    $locationStr = implode(', ', array_filter([$booking->customer_address, $booking->customer_city, $booking->customer_postcode])) ?: 'Location provided on booking';
@endphp

@section('title', 'Your repair visit is confirmed - MCS Network')
@section('preheader', "Hi {$customerFirstName}, your repair visit with {$engineerName} is confirmed for {$dateStr}.")
@section('footer_reason', 'You are receiving this email because your repair assessment booking has been allocated an engineer.')

@section('content')
    <h1 style="margin: 0 0 16px 0; font-size: 24px; font-weight: 700; color: #111827; line-height: 1.3;">
        Your repair visit is confirmed
    </h1>

    <p style="margin: 0 0 20px 0; font-size: 14px; line-height: 1.6; color: #374151;">
        Hi {{ $customerFirstName }}, certified mobile engineer <strong>{{ $engineerName }}</strong> has accepted your booking and will visit your location to inspect the reported fault.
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
                        <td style="padding: 6px 0; color: #6b7280;">Confirmed Engineer</td>
                        <td style="padding: 6px 0; color: #111827; font-weight: 600; text-align: right;">{{ $engineerName }}</td>
                    </tr>
                    <tr>
                        <td style="padding: 6px 0; color: #6b7280;">Appointment Date</td>
                        <td style="padding: 6px 0; color: #111827; font-weight: 600; text-align: right;">{{ $dateStr }}</td>
                    </tr>
                    <tr>
                        <td style="padding: 6px 0; color: #6b7280;">Arrival Window</td>
                        <td style="padding: 6px 0; color: #111827; font-weight: 600; text-align: right;">{{ $slotStr }}</td>
                    </tr>
                    <tr>
                        <td style="padding: 6px 0; color: #6b7280; vertical-align: top;">Site Address</td>
                        <td style="padding: 6px 0; color: #111827; font-weight: 600; text-align: right;">{{ $locationStr }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <p style="margin: 0 0 16px 0; font-size: 14px; line-height: 1.6; color: #374151;">
        During the visit, {{ $engineerName }} will thoroughly diagnose the problem. Afterwards, you will receive a transparent, itemized repair quote via email which you can review and accept online.
    </p>
@endsection

