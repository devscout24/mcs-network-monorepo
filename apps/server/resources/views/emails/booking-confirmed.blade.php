@extends('emails.layout')

@php
    $customerFirstName = explode(' ', trim($booking->customer_name ?? 'there'))[0];
    $primaryService = $booking->items->first()?->service?->name ?? 'Habitation Checks';
    $dateStr = $booking->preferred_date ? $booking->preferred_date->format('D j M Y') : 'Date to be confirmed';
    $slotStr = $booking->preferred_time_slot ?? '08:00 – 12:00';
    $locationStr = implode(', ', array_filter([$booking->customer_address, $booking->customer_city, $booking->customer_postcode])) ?: 'Location provided on booking';
    $assignedUser = $booking->job?->engineer?->user;
    $engineerName = $assignedUser ? $assignedUser->name : 'Allocated by dispatch prior to service';
    $amountFormatted = number_format((float) ($booking->total_amount ?: 0), 2);
    
    // Calendar URL (Google Calendar template)
    $calTitle = urlencode("MCS Network - {$primaryService}");
    $calLocation = urlencode($locationStr);
    $calDetails = urlencode("Booking Reference: {$booking->reference}\n" . ($assignedUser ? "Engineer: {$engineerName}\n" : "") . "Vehicle: " . ($booking->vehicle?->registration_number ?? 'Motorhome'));
    $calDateParam = $booking->preferred_date ? $booking->preferred_date->format('Ymd') : date('Ymd');
    $calendarUrl = "https://calendar.google.com/calendar/render?action=TEMPLATE&text={$calTitle}&dates={$calDateParam}T080000Z/{$calDateParam}T120000Z&details={$calDetails}&location={$calLocation}";
@endphp

@section('title', 'Your booking is confirmed - MCS Network')
@section('preheader', "Hi {$customerFirstName}, thanks for booking with MCS Network. Reference: {$booking->reference}")
@section('footer_reason', 'You are receiving this email because you booked a leisure vehicle service with MCS Network.')

@section('content')
    <h1 style="margin: 0 0 16px 0; font-size: 24px; font-weight: 700; color: #111827; line-height: 1.3;">
        Your booking is confirmed
    </h1>

    <p style="margin: 0 0 24px 0; font-size: 14px; line-height: 1.6; color: #374151;">
        Hi {{ $customerFirstName }}, thanks for booking with MCS Network. Here are your booking details:
    </p>

    <!-- Details Card -->
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color: #f8fafc; border: 1px solid #e5e7eb; border-radius: 12px; margin: 0 0 24px 0; overflow: hidden;">
        <tr>
            <td style="padding: 20px 24px;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="font-size: 14px; line-height: 1.6;">
                    <tr>
                        <td style="padding: 6px 0; color: #6b7280; width: 35%;">Reference</td>
                        <td style="padding: 6px 0; color: #16a34a; font-weight: 700; font-family: monospace; font-size: 15px; text-align: right;">{{ $booking->reference }}</td>
                    </tr>
                    <tr>
                        <td style="padding: 6px 0; color: #6b7280;">Service</td>
                        <td style="padding: 6px 0; color: #111827; font-weight: 600; text-align: right;">{{ $primaryService }}</td>
                    </tr>
                    <tr>
                        <td style="padding: 6px 0; color: #6b7280;">Date</td>
                        <td style="padding: 6px 0; color: #111827; font-weight: 600; text-align: right;">{{ $dateStr }}</td>
                    </tr>
                    <tr>
                        <td style="padding: 6px 0; color: #6b7280;">Time Window</td>
                        <td style="padding: 6px 0; color: #111827; font-weight: 600; text-align: right;">{{ $slotStr }}</td>
                    </tr>
                    <tr>
                        <td style="padding: 6px 0; color: #6b7280; vertical-align: top;">Location</td>
                        <td style="padding: 6px 0; color: #111827; font-weight: 600; text-align: right;">{{ $locationStr }}</td>
                    </tr>
                    <tr>
                        <td style="padding: 6px 0; color: #6b7280;">Engineer</td>
                        <td style="padding: 6px 0; color: #111827; font-weight: 600; text-align: right;">{{ $engineerName }}</td>
                    </tr>
                    <tr>
                        <td style="padding: 6px 0; color: #6b7280; border-top: 1px solid #e5e7eb; padding-top: 10px;">Pre-Auth Total</td>
                        <td style="padding: 6px 0; color: #111827; font-weight: 700; font-size: 16px; text-align: right; border-top: 1px solid #e5e7eb; padding-top: 10px;">&pound;{{ $amountFormatted }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <div style="margin: 0 0 24px 0;">
        <a href="{{ $calendarUrl }}" target="_blank" style="display: inline-block; background-color: #16a34a; color: #ffffff; font-size: 14px; font-weight: 600; text-decoration: none; padding: 12px 24px; border-radius: 8px; text-align: center;">
            Add to Calendar
        </a>
    </div>

    <p style="margin: 0 0 16px 0; font-size: 14px; line-height: 1.6; color: #374151;">
        @if(!$assignedUser)
            Our dispatch team is currently allocating the nearest certified mobile engineer to your booking. You will receive an email update once assigned.<br><br>
        @endif
        Please ensure your vehicle is accessible and someone is on site for the appointment window.
    </p>

    <p style="margin: 0; font-size: 13px; line-height: 1.6; color: #6b7280;">
        Need to make a change? Reply to this email or call {{ \App\Support\Company::phone() }}.
    </p>
@endsection
