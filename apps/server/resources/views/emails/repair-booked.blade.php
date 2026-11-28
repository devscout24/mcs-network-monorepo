@extends('emails.layout')

@php
    $booking = $job->booking;
    $customerFirstName = explode(' ', trim($booking->customer_name ?? 'there'))[0];
    $engineerName = $job->engineer?->user?->name ?? 'Your Certified Engineer';
    $dateStr = $appointment->scheduled_date ? $appointment->scheduled_date->format('l, j F Y') : 'Date to be confirmed';
    $slotLabel = $appointment->time_slot === 'afternoon' ? '12:00 PM – 4:00 PM (Afternoon)' : '8:00 AM – 12:00 PM (Morning)';
@endphp

@section('title', 'Your repair is booked - MCS Network')
@section('preheader', "Hi {$customerFirstName}, your repair appointment is confirmed for {$dateStr}.")
@section('footer_reason', 'You are receiving this confirmation because your repair appointment was scheduled.')

@section('content')
    <h1 style="margin: 0 0 16px 0; font-size: 24px; font-weight: 700; color: #111827; line-height: 1.3;">
        Your repair is booked
    </h1>

    <p style="margin: 0 0 20px 0; font-size: 14px; line-height: 1.6; color: #374151;">
        Hi {{ $customerFirstName }}, <strong>{{ $engineerName }}</strong> has scheduled your repair visit.
    </p>

    <!-- Details Card -->
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color: #f8fafc; border: 1px solid #e5e7eb; border-radius: 12px; margin: 0 0 24px 0; overflow: hidden;">
        <tr>
            <td style="padding: 20px 24px;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="font-size: 14px; line-height: 1.6;">
                    <tr>
                        <td style="padding: 6px 0; color: #6b7280; width: 35%;">Booking Reference</td>
                        <td style="padding: 6px 0; color: #16a34a; font-weight: 700; font-family: monospace; font-size: 15px; text-align: right;">{{ $booking?->reference ?? 'MCS-' . $job->id }}</td>
                    </tr>
                    <tr>
                        <td style="padding: 6px 0; color: #6b7280;">Confirmed Engineer</td>
                        <td style="padding: 6px 0; color: #111827; font-weight: 600; text-align: right;">{{ $engineerName }}</td>
                    </tr>
                    <tr>
                        <td style="padding: 6px 0; color: #6b7280;">Repair Date</td>
                        <td style="padding: 6px 0; color: #111827; font-weight: 600; text-align: right;">{{ $dateStr }}</td>
                    </tr>
                    <tr>
                        <td style="padding: 6px 0; color: #6b7280;">Arrival Window</td>
                        <td style="padding: 6px 0; color: #111827; font-weight: 600; text-align: right;">{{ $slotLabel }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <div style="background-color: #f0fdf4; border-left: 4px solid #16a34a; padding: 14px 16px; border-radius: 4px; margin-bottom: 20px;">
        <p style="margin: 0; font-size: 13px; color: #166534; line-height: 1.5;">
            <strong>On the day:</strong> {{ $engineerName }} will arrive with the ordered replacement parts to execute the repair, test the system, and upload proof of completion.
        </p>
    </div>
@endsection

