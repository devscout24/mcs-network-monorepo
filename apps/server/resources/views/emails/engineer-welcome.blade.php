@extends('emails.layout')

@php
    $engineerFullName = $user->name ?? 'Tom Mitchell';
    $firstName = explode(' ', trim($engineerFullName))[0];
    $loginEmail = $user->email ?? "";
    $setupUrl = $setupUrl ?? '#';
@endphp

@section('title', 'Welcome to MCS Network - Set Your Password')
@section('preheader', "Welcome to the MCS Network team, {$firstName}! Please activate your certified engineer account.")
@section('footer_reason', 'You are receiving this welcome invitation because your partner application to join the MCS Network was approved.')

@section('content')
    <h1 style="margin: 0 0 16px 0; font-size: 24px; font-weight: 700; color: #111827; line-height: 1.3;">
        Welcome to the team, {{ $firstName }}!
    </h1>

    <p style="margin: 0 0 24px 0; font-size: 14px; line-height: 1.6; color: #374151;">
        Your partner application has been approved by the MCS compliance desk. Your engineer account has been created and is ready to be activated.
    </p>

    <!-- Details Card -->
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color: #f8fafc; border: 1px solid #e5e7eb; border-radius: 12px; margin: 0 0 24px 0; overflow: hidden;">
        <tr>
            <td style="padding: 20px 24px;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="font-size: 14px; line-height: 1.6;">
                    <tr>
                        <td style="padding: 6px 0; color: #6b7280; width: 35%;">Account Name</td>
                        <td style="padding: 6px 0; color: #111827; font-weight: 600; text-align: right;">{{ $engineerFullName }}</td>
                    </tr>
                    <tr>
                        <td style="padding: 6px 0; color: #6b7280;">Login Email</td>
                        <td style="padding: 6px 0; color: #111827; font-weight: 600; text-align: right;">{{ $loginEmail }}</td>
                    </tr>
                    <tr>
                        <td style="padding: 6px 0; color: #6b7280;">Status</td>
                        <td style="padding: 6px 0; color: #16a34a; font-weight: 700; text-align: right;">Approved &bull; Pending Password</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <div style="margin: 0 0 24px 0;">
        <a href="{{ $setupUrl }}" target="_blank" style="display: inline-block; background-color: #16a34a; color: #ffffff; font-size: 14px; font-weight: 600; text-decoration: none; padding: 12px 28px; border-radius: 8px; text-align: center;">
            Set Your Password &rarr;
        </a>
    </div>

    <p style="margin: 0 0 16px 0; font-size: 14px; line-height: 1.6; color: #374151;">
        Once you set your password, you will be able to log in to the certified engineer portal, configure your 7-day availability schedule, set your operating territory radius, and start receiving job dispatch offers.
    </p>

    <p style="margin: 0; font-size: 13px; line-height: 1.6; color: #6b7280;">
        If you have questions or need onboarding assistance, reply directly to this email or call {{ \App\Support\Company::phone() }}.
    </p>
@endsection
