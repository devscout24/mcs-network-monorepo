@extends('emails.layout')

@php
    $frontendUrl = rtrim(config('services.frontend_url'), '/');
@endphp

@section('title', 'SMTP Connection Test Verification')
@section('preheader', 'Your SMTP mail server configuration on MCS Network has been verified successfully.')
@section('footer_reason', 'You received this email because an administrator initiated an SMTP connection test from the MCS Network Dashboard.')

@section('content')
    <div
        style="display: inline-block; padding: 4px 12px; background-color: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 9999px; color: #16a34a; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 16px;">
        ✓ SMTP Relay Connected
    </div>

    <h1 style="margin: 0 0 16px 0; font-size: 24px; font-weight: 700; color: #111827; line-height: 1.3;">
        Mail Server Operational
    </h1>

    <p style="margin: 0 0 20px 0; font-size: 14px; line-height: 1.6; color: #374151;">
        This test message confirms that your <strong>SMTP mail delivery server</strong> is successfully configured and authenticated on the <strong>MCS Network Super Admin Dashboard</strong>. All platform transactional emails (customer booking confirmations, engineer job offers, quotes, and payouts) are ready to deliver reliably.
    </p>

    <!-- Diagnostics Card -->
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"
        style="background-color: #f8fafc; border: 1px solid #e5e7eb; border-radius: 12px; margin: 0 0 24px 0; overflow: hidden;">
        <tr>
            <td style="padding: 20px 24px;">
                <div style="font-size: 14px; font-weight: 700; color: #111827; margin-bottom: 14px;">
                    Connection Diagnostics
                </div>
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="font-size: 13px; color: #4b5563;">
                    <tr>
                        <td style="padding: 6px 0; font-weight: 600; color: #1f2937; width: 140px;">Mailer Driver:</td>
                        <td style="padding: 6px 0; font-family: monospace; color: #0284c7;">{{ $diagnostics['mailer'] ?? config('mail.default') }}</td>
                    </tr>
                    <tr>
                        <td style="padding: 6px 0; font-weight: 600; color: #1f2937;">SMTP Host:</td>
                        <td style="padding: 6px 0; font-family: monospace; color: #111827;">{{ $diagnostics['host'] ?? config('mail.mailers.smtp.host') }}</td>
                    </tr>
                    <tr>
                        <td style="padding: 6px 0; font-weight: 600; color: #1f2937;">Port &amp; Security:</td>
                        <td style="padding: 6px 0; font-family: monospace; color: #111827;">Port {{ $diagnostics['port'] ?? config('mail.mailers.smtp.port') }} ({{ strtoupper($diagnostics['encryption'] ?? config('mail.mailers.smtp.encryption', 'None')) }})</td>
                    </tr>
                    <tr>
                        <td style="padding: 6px 0; font-weight: 600; color: #1f2937;">Sender Identity:</td>
                        <td style="padding: 6px 0; color: #111827;">{{ $diagnostics['from_name'] ?? config('mail.from.name') }} &lt;{{ $diagnostics['from_address'] ?? config('mail.from.address') }}&gt;</td>
                    </tr>
                    <tr>
                        <td style="padding: 6px 0; font-weight: 600; color: #1f2937;">Verified At:</td>
                        <td style="padding: 6px 0; color: #6b7280;">{{ $sentAt }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <p style="margin: 0; font-size: 13px; line-height: 1.5; color: #6b7280;">
        You do not need to reply to this email. You can manage or update your SMTP credentials at any time in the <strong>Super Admin Dashboard &gt; Platform Settings &gt; Mail / SMTP Gateway</strong> tab.
    </p>
@endsection
