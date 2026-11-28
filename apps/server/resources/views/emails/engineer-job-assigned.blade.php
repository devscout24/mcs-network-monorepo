@extends('emails.layout')

@php
    $engineerName = $engineer->user?->name ?? 'Engineer';
    $engineerFirstName = explode(' ', trim($engineerName))[0];
    $primaryService = $booking?->items?->first()?->service?->name ?? 'Motorhome & Caravan Service';
    $dateStr = $booking?->preferred_date ? \Illuminate\Support\Carbon::parse($booking->preferred_date)->format('D j M Y') : 'Scheduled via Dispatch';
    $timeSlot = $booking?->preferred_time_slot ? ucfirst($booking->preferred_time_slot) : 'Appointment window';
    $locationStr = implode(', ', array_filter([$booking?->customer_city, $booking?->customer_postcode])) ?: 'Location provided on accept';
    $vehicleStr = trim(($booking?->vehicle?->make ?? '') . ' ' . ($booking?->vehicle?->model ?? 'Leisure Vehicle'));
    $vehicleReg = $booking?->vehicle?->registration_number ?? 'REG PENDING';
    $estPay = $job->earning?->net_amount ?? ($booking?->items?->first()?->price_at_booking ?? $booking?->total_amount ?? 120.00);
    $dashboardUrl = rtrim(config('services.frontend_url'), '/') . "/dashboard/jobs/{$job->id}";
@endphp

@section('title', 'New Job Dispatched - MCS Network')
@section('preheader', "New job offer: {$primaryService} in {$locationStr} on {$dateStr}. Estimated payout: £" . number_format((float)$estPay, 2))
@section('footer_reason', 'You are receiving this job offer because you are an approved certified engineer on the MCS Network.')

@section('content')
    <h1 style="margin: 0 0 16px 0; font-size: 24px; font-weight: 700; color: #111827; line-height: 1.3;">
        New job offer available
    </h1>

    <p style="margin: 0 0 24px 0; font-size: 14px; line-height: 1.6; color: #374151;">
        Hi {{ $engineerFirstName }}, a new service booking in your coverage territory has been dispatched to your engineer portal.
    </p>

    <!-- Details Card -->
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color: #f8fafc; border: 1px solid #e5e7eb; border-radius: 12px; margin: 0 0 24px 0; overflow: hidden;">
        <tr>
            <td style="padding: 20px 24px;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="font-size: 14px; line-height: 1.6;">
                    <tr>
                        <td style="padding: 6px 0; color: #6b7280; width: 35%;">Job Reference</td>
                        <td style="padding: 6px 0; color: #111827; font-weight: 700; font-family: monospace; text-align: right;">{{ $booking?->reference ?? "#JOB-{$job->id}" }}</td>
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
                        <td style="padding: 6px 0; color: #6b7280;">Time Slot</td>
                        <td style="padding: 6px 0; color: #111827; font-weight: 600; text-align: right;">{{ $timeSlot }}</td>
                    </tr>
                    <tr>
                        <td style="padding: 6px 0; color: #6b7280;">Location Area</td>
                        <td style="padding: 6px 0; color: #111827; font-weight: 600; text-align: right;">{{ $locationStr }}</td>
                    </tr>
                    <tr>
                        <td style="padding: 6px 0; color: #6b7280;">Vehicle</td>
                        <td style="padding: 6px 0; color: #111827; font-weight: 600; text-align: right;">{{ $vehicleStr }} ({{ $vehicleReg }})</td>
                    </tr>
                    <tr>
                        <td style="padding: 6px 0; color: #6b7280; border-top: 1px solid #e5e7eb; padding-top: 10px;">Net Payout</td>
                        <td style="padding: 6px 0; color: #16a34a; font-weight: 700; font-size: 16px; text-align: right; border-top: 1px solid #e5e7eb; padding-top: 10px;">&pound;{{ number_format((float)$estPay, 2) }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <div style="margin: 0 0 24px 0;">
        <a href="{{ $dashboardUrl }}" target="_blank" style="display: inline-block; background-color: #16a34a; color: #ffffff; font-size: 14px; font-weight: 600; text-decoration: none; padding: 12px 24px; border-radius: 8px; text-align: center;">
            Review &amp; Accept Job in Portal
        </a>
    </div>

    <p style="margin: 0 0 16px 0; font-size: 14px; line-height: 1.6; color: #374151;">
        Please review and accept or decline this offer promptly to prevent booking delays for the customer.
    </p>

    <p style="margin: 0; font-size: 13px; line-height: 1.6; color: #6b7280;">
        If you have questions about this assignment, reply directly to this email or call engineer support on {{ \App\Support\Company::phone() }}.
    </p>
@endsection
