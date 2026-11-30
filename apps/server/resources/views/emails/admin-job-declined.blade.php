@extends('emails.layout')
@section('title', 'Job Declined by Engineer')
@section('content')
    <h2 style="font-size:20px;color:#111827;margin-top:0;">Engineer Declined Assigned Job</h2>
    <p style="font-size:14px;color:#374151;line-height:1.6;">
        An engineer has declined an assigned service job and it has been returned to the dispatch pool for reassignment.
    </p>
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#f6f8f8;border-radius:10px;padding:16px;margin:16px 0;font-size:13px;color:#111827;">
        <tr><td style="padding:4px 0;"><strong>Booking Reference:</strong> {{ $job->booking?->reference ?? ('#' . $job->id) }}</td></tr>
        <tr><td style="padding:4px 0;"><strong>Customer:</strong> {{ $job->booking?->customer_name ?? 'N/A' }} ({{ $job->booking?->customer_postcode ?? 'N/A' }})</td></tr>
        <tr><td style="padding:4px 0;"><strong>Preferred Date:</strong> {{ $job->booking?->preferred_date ? \Carbon\Carbon::parse($job->booking->preferred_date)->format('D, j M Y') : 'N/A' }}</td></tr>
        <tr><td style="padding:4px 0;"><strong>Declined By:</strong> {{ $engineer?->user?->name ?? 'Engineer' }}</td></tr>
        <tr><td style="padding:4px 0;"><strong>Reason:</strong> {{ $reason }}</td></tr>
    </table>
    <p style="margin:20px 0;">
        <a href="{{ $adminJobUrl }}" style="display:inline-block;background:#16a34a;color:#ffffff;font-weight:700;font-size:13px;padding:12px 22px;border-radius:8px;text-decoration:none;">
            Open Job in Admin Panel
        </a>
    </p>
@endsection
