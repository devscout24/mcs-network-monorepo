@extends('emails.layout')

@php
    $job = $quote->job;
    $booking = $job?->booking;
    $engineerName = $job?->engineer?->user?->name ?? 'Assigned Engineer';
    $customerName = $booking?->customer_name ?? 'Customer';
    $parts = $quote->parts;
    $delivery = $quote->delivery;
    $adminJobUrl = url('/admin/jobs/' . $job->id);
@endphp

@section('title', 'Quote paid: order the parts - MCS Operations')
@section('preheader', "Action required: Customer paid quote {$quote->quote_reference}. Order parts now.")
@section('footer_reason', 'This internal operational notice is sent to MCS Platform Operations when quote payment completes.')

@section('content')
    <h1 style="margin: 0 0 16px 0; font-size: 24px; font-weight: 700; color: #111827; line-height: 1.3;">
        Quote paid: order the parts
    </h1>

    <p style="margin: 0 0 20px 0; font-size: 14px; line-height: 1.6; color: #374151;">
        Customer <strong>{{ $customerName }}</strong> has paid repair quote <strong>{{ $quote->quote_reference }}</strong>. Please order the required trade parts from the central supplier account.
    </p>

    <!-- Details Card -->
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color: #f8fafc; border: 1px solid #e5e7eb; border-radius: 12px; margin: 0 0 24px 0; overflow: hidden;">
        <tr>
            <td style="padding: 20px 24px;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="font-size: 14px; line-height: 1.6;">
                    <tr>
                        <td style="padding: 6px 0; color: #6b7280; width: 35%;">Job Ref</td>
                        <td style="padding: 6px 0; color: #111827; font-weight: 700; font-family: monospace; font-size: 15px; text-align: right;">{{ $booking?->reference ?? 'MCS-' . $job->id }}</td>
                    </tr>
                    <tr>
                        <td style="padding: 6px 0; color: #6b7280;">Vehicle</td>
                        <td style="padding: 6px 0; color: #111827; font-weight: 600; text-align: right;">{{ $booking?->vehicle?->make }} {{ $booking?->vehicle?->model }} ({{ $booking?->vehicle?->registration_number }})</td>
                    </tr>
                    <tr>
                        <td style="padding: 6px 0; color: #6b7280;">Engineer</td>
                        <td style="padding: 6px 0; color: #111827; font-weight: 600; text-align: right;">{{ $engineerName }}</td>
                    </tr>
                    <tr>
                        <td style="padding: 6px 0; color: #6b7280;">Customer</td>
                        <td style="padding: 6px 0; color: #111827; font-weight: 600; text-align: right;">{{ $customerName }} ({{ $booking?->customer_postcode }})</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <h2 style="font-size: 16px; font-weight: 700; color: #111827; margin: 0 0 12px 0;">Parts to Order (at cost):</h2>
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-bottom: 24px; border-collapse: collapse;">
        <thead>
            <tr style="border-bottom: 1px solid #e5e7eb; text-align: left;">
                <th style="padding: 8px 0; font-size: 13px; color: #6b7280;">Item</th>
                <th style="padding: 8px 0; font-size: 13px; color: #6b7280; text-align: right;">Trade Cost</th>
            </tr>
        </thead>
        <tbody>
            @foreach($parts as $part)
                <tr style="border-bottom: 1px solid #f3f4f6;">
                    <td style="padding: 8px 0; font-size: 14px; color: #111827;">{{ $part->description }}</td>
                    <td style="padding: 8px 0; font-size: 14px; color: #111827; font-weight: 600; text-align: right;">£{{ number_format((float) $part->cost_price, 2) }}</td>
                </tr>
            @endforeach
            @foreach($delivery as $del)
                <tr style="border-bottom: 1px solid #f3f4f6;">
                    <td style="padding: 8px 0; font-size: 14px; color: #111827;">{{ $del->description }}</td>
                    <td style="padding: 8px 0; font-size: 14px; color: #111827; font-weight: 600; text-align: right;">£{{ number_format((float) $del->cost_price, 2) }}</td>
                </tr>
            @endforeach
            <tr>
                <td style="padding: 12px 0; font-size: 14px; font-weight: 700; color: #111827;">Total to Order</td>
                <td style="padding: 12px 0; font-size: 15px; font-weight: 700; color: #16a34a; text-align: right;">£{{ number_format((float) ($quote->parts_subtotal + $quote->delivery_subtotal), 2) }} + VAT</td>
            </tr>
        </tbody>
    </table>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin: 0 0 24px 0;">
        <tr>
            <td align="center">
                <a href="{{ $adminJobUrl }}" style="display: inline-block; background-color: #0f172a; color: #ffffff; font-size: 15px; font-weight: 700; text-decoration: none; padding: 12px 28px; border-radius: 8px;">
                    Open the job in admin
                </a>
            </td>
        </tr>
    </table>
@endsection

