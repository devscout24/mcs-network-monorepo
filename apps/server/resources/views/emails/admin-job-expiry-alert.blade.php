@extends('emails.layout')
@section('title', $alertType === 'unaccepted_job' ? 'Job Unaccepted by Engineer' : 'Booking Payment Hold Expiring Soon')
@section('content')
    <h2 style="font-size:20px;color:#111827;margin-top:0;">
        {{ $alertType === 'unaccepted_job' ? 'Assigned Job Not Yet Accepted' : 'Stripe Card Hold Approaching 7-Day Expiry' }}
    </h2>
    <p style="font-size:14px;color:#374151;line-height:1.6;">
        {{ $details }}
    </p>
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#f6f8f8;border-radius:10px;padding:16px;margin:16px 0;font-size:13px;color:#111827;">
        <tr><td style="padding:4px 0;"><strong>Booking Reference:</strong> {{ $booking->reference ?? ('#' . $booking->id) }}</td></tr>
        <tr><td style="padding:4px 0;"><strong>Customer:</strong> {{ $booking->customer_name ?? 'N/A' }} ({{ $booking->customer_postcode ?? 'N/A' }})</td></tr>
        <tr><td style="padding:4px 0;"><strong>Preferred Date:</strong> {{ $booking->preferred_date ? \Carbon\Carbon::parse($booking->preferred_date)->format('D, j M Y') : 'N/A' }}</td></tr>
        @if($job?->engineer?->user)
            <tr><td style="padding:4px 0;"><strong>Assigned Engineer:</strong> {{ $job->engineer->user->name }}</td></tr>
        @endif
        <tr><td style="padding:4px 0;"><strong>Status:</strong> {{ ucfirst(str_replace('_', ' ', (string) ($job?->status ?? $booking->status))) }}</td></tr>
    </table>
    <p style="margin:20px 0;">
        <a href="{{ $adminUrl }}" style="display:inline-block;background:#16a34a;color:#ffffff;font-weight:700;font-size:13px;padding:12px 22px;border-radius:8px;text-decoration:none;">
            Open in Admin Panel
        </a>
    </p>
@endsection
