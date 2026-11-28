@extends('emails.layout')

@section('title', 'We have your application - MCS Network')
@section('preheader', 'Thank you for applying to join the MCS Network engineer team. We have your details.')
@section('footer_reason', 'You are receiving this email because you applied to, or work with, MCS Network as an engineer.')

@section('content')
    <h1 style="margin: 0 0 16px 0; font-size: 24px; font-weight: 700; color: #111827; line-height: 1.3;">
        We have your application
    </h1>

    <p style="margin: 0 0 24px 0; font-size: 14px; line-height: 1.6; color: #374151;">
        Hi {{ explode(' ', $application->name)[0] }}, thank you for applying to join the MCS Network engineer team. We have your details.
    </p>

    <!-- Details Card -->
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color: #f8fafc; border: 1px solid #e5e7eb; border-radius: 12px; margin: 0 0 24px 0; overflow: hidden;">
        <tr>
            <td style="padding: 20px 24px;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="font-size: 14px; line-height: 1.6;">
                    <tr>
                        <td style="padding: 6px 0; color: #6b7280; width: 35%;">Name</td>
                        <td style="padding: 6px 0; color: #111827; font-weight: 600; text-align: right;">{{ $application->name }}</td>
                    </tr>
                    <tr>
                        <td style="padding: 6px 0; color: #6b7280;">Email</td>
                        <td style="padding: 6px 0; color: #111827; font-weight: 600; text-align: right;">{{ $application->email }}</td>
                    </tr>
                    <tr>
                        <td style="padding: 6px 0; color: #6b7280;">Telephone</td>
                        <td style="padding: 6px 0; color: #111827; font-weight: 600; text-align: right;">{{ $application->phone }}</td>
                    </tr>
                    <tr>
                        <td style="padding: 6px 0; color: #6b7280;">Location</td>
                        <td style="padding: 6px 0; color: #111827; font-weight: 600; text-align: right;">{{ $application->service_area ?? $application->postcode }}</td>
                    </tr>
                    @if(!empty($application->qualifications) && is_array($application->qualifications))
                    <tr>
                        <td style="padding: 6px 0; color: #6b7280; vertical-align: top;">Qualifications</td>
                        <td style="padding: 6px 0; color: #111827; font-weight: 600; text-align: right;">{{ implode(', ', $application->qualifications) }}</td>
                    </tr>
                    @endif
                </table>
            </td>
        </tr>
    </table>

    <p style="margin: 0 0 16px 0; font-size: 14px; line-height: 1.6; color: #374151;">
        A member of the MCS Network team will contact you about the next steps. Applying does not guarantee a place on the network.
    </p>

    <p style="margin: 0; font-size: 13px; line-height: 1.6; color: #6b7280;">
        If any of these details are wrong, reply to this email.
    </p>
@endsection
