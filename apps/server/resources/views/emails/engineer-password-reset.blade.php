@extends('emails.layout')

@php
    $userName = $user->name ?? 'Engineer';
    $firstName = explode(' ', trim($userName))[0];
    $resetUrl = $resetUrl ?? '#';
@endphp

@section('title', 'Reset Your MCS Network Password')
@section('preheader', 'A password reset request was made for your MCS Network certified engineer account.')
@section('footer_reason', 'You are receiving this security email because a password reset was requested for your MCS Network account.')

@section('content')
    <h1 style="margin: 0 0 16px 0; font-size: 24px; font-weight: 700; color: #111827; line-height: 1.3;">
        Reset your password
    </h1>

    <p style="margin: 0 0 20px 0; font-size: 14px; line-height: 1.6; color: #374151;">
        Hi {{ $firstName }}, we received a request to reset the password for your MCS Network account ({{ $user->email }}).
    </p>

    <div style="margin: 0 0 24px 0;">
        <a href="{{ $resetUrl }}" target="_blank" style="display: inline-block; background-color: #16a34a; color: #ffffff; font-size: 14px; font-weight: 600; text-decoration: none; padding: 12px 28px; border-radius: 8px; text-align: center;">
            Reset Your Password &rarr;
        </a>
    </div>

    <p style="margin: 0 0 16px 0; font-size: 13px; line-height: 1.6; color: #6b7280;">
        This secure link will expire in <strong>60 minutes</strong>. If you did not make this request, you can safely ignore this email; your account and password remain secure.
    </p>

    <p style="margin: 0; font-size: 13px; line-height: 1.6; color: #6b7280;">
        If you have trouble clicking the button, copy and paste this URL into your browser:<br>
        <span style="font-family: monospace; font-size: 11px; word-break: break-all; color: #16a34a;">{{ $resetUrl }}</span>
    </p>
@endsection
