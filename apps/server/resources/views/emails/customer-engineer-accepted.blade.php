@extends('emails.layout')

@php
    $customerFirstName = explode(' ', trim($booking->customer_name ?? 'there'))[0];
    $engineerName = $engineer->user?->name ?? 'Your Engineer';
    $services = $booking->items->map(fn($item) => $item->service?->name ?? '')->filter()->implode(', ') ?: 'Leisure Vehicle Service';
    $dateStr = $booking->preferred_date ? \Carbon\Carbon::parse($booking->preferred_date)->format('D j M Y') : 'Date to be confirmed';
    $slotStr = $booking->preferred_time_slot ? ucfirst($booking->preferred_time_slot) : 'Appointment window';
    $vehicleStr = $booking->vehicle ? trim("{$booking->vehicle->make} {$booking->vehicle->model} " . ($booking->vehicle->registration ? "({$booking->vehicle->registration})" : "")) : 'Leisure Vehicle';
@endphp

@section('title', 'Appointment Confirmed - MCS Network')
@section('preheader', "{$engineerName} has confirmed your appointment for booking #{$booking->reference}.")
@section('footer_reason', 'You are receiving this confirmation regarding your scheduled appointment with MCS Network.')

@section('content')
    <h1 style="margin: 0 0 16px 0; font-size: 24px; font-weight: 700; color: #111827; line-height: 1.3;">
        {{ $engineerName }} has confirmed your appointment
    </h1>

    <p style="margin: 0 0 24px 0; font-size: 14px; line-height: 1.6; color: #374151;">
        Hi {{ $customerFirstName }}, your certified mobile engineer has accepted and locked your appointment into their route schedule.
    </p>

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
                        <td style="padding: 6px 0; color: #6b7280;">Confirmed Engineer</td>
                        <td style="padding: 6px 0; color: #16a34a; font-weight: 700; text-align: right;">{{ $engineerName }}</td>
                    </tr>
                    <tr>
                        <td style="padding: 6px 0; color: #6b7280;">Service</td>
                        <td style="padding: 6px 0; color: #111827; font-weight: 600; text-align: right;">{{ $services }}</td>
                    </tr>
                    <tr>
                        <td style="padding: 6px 0; color: #6b7280;">Vehicle</td>
                        <td style="padding: 6px 0; color: #111827; font-weight: 600; text-align: right;">{{ $vehicleStr }}</td>
                    </tr>
                    <tr>
                        <td style="padding: 6px 0; color: #6b7280;">Date</td>
                        <td style="padding: 6px 0; color: #111827; font-weight: 600; text-align: right;">{{ $dateStr }}</td>
                    </tr>
                    <tr>
                        <td style="padding: 6px 0; color: #6b7280;">Time Window</td>
                        <td style="padding: 6px 0; color: #111827; font-weight: 600; text-align: right;">{{ $slotStr }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <p style="margin: 0 0 16px 0; font-size: 14px; line-height: 1.6; color: #374151;">
        The engineer will arrive during your allocated time window. Upon completion of the service and inspection checklist, funds will be captured and your certified report emailed directly to you.
    </p>

    <p style="margin: 0; font-size: 13px; line-height: 1.6; color: #6b7280;">
        Need to change appointment details? Reply directly to this email or call {{ \App\Support\Company::phone() }}.
    </p>
@endsection
