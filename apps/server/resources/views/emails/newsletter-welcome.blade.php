@extends('emails.layout')

@php
    $frontendUrl = rtrim(config('services.frontend_url'), '/');
    $unsubUrl = $unsubscribeUrl ?? ($frontendUrl . '/newsletter/unsubscribe');
@endphp

@section('title', 'Welcome to the MCS Network Newsletter')
@section('preheader', 'Thank you for subscribing to the UK leisure vehicle servicing network.')
@section('footer_reason', 'You received this email because you subscribed to the MCS Network newsletter.')

@section('content')
    <div
        style="display: inline-block; padding: 4px 12px; background-color: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 9999px; color: #16a34a; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 16px;">
        Welcome to the Community
    </div>

    <h1 style="margin: 0 0 16px 0; font-size: 24px; font-weight: 700; color: #111827; line-height: 1.3;">
        Welcome to MCS Network
    </h1>

    <p style="margin: 0 0 20px 0; font-size: 14px; line-height: 1.6; color: #374151;">
        Thank you for subscribing! You are now connected with the UK's nationwide network of certified mobile motorhome and
        caravan engineers.
    </p>

    <!-- Highlights Card -->
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"
        style="background-color: #f8fafc; border: 1px solid #e5e7eb; border-radius: 12px; margin: 0 0 24px 0; overflow: hidden;">
        <tr>
            <td style="padding: 20px 24px;">
                <div style="font-size: 14px; font-weight: 700; color: #111827; margin-bottom: 12px;">
                    What to expect in your inbox:
                </div>
                <ul style="margin: 0; padding-left: 20px; font-size: 13.5px; line-height: 1.6; color: #4b5563;">
                    <li style="margin-bottom: 8px;"><strong>Seasonal Habitation Guides:</strong> Spring de-winterisation and
                        autumn storage advice.</li>
                    <li style="margin-bottom: 8px;"><strong>LPG Gas &amp; Electrical Safety:</strong> Crucial safety updates
                        to protect your vehicle.</li>
                    <li style="margin-bottom: 8px;"><strong>Regional Coverage Updates:</strong> New mobile engineers joining
                        your area.</li>
                    <li><strong>Exclusive Subscriber Offers:</strong> Seasonal discounts on full inspections.</li>
                </ul>
            </td>
        </tr>
    </table>

    <p style="margin: 0 0 24px 0; font-size: 14px; line-height: 1.6; color: #374151;">
        Planning your next trip? Our certified engineers service your leisure vehicle wherever it is parked — driveway,
        pitch, or storage yard.
    </p>

    <!-- CTAs -->
    <div style="margin: 0 0 24px 0;">
        <a href="{{ $frontendUrl }}/booking" target="_blank"
            style="display: inline-block; background-color: #16a34a; color: #ffffff; font-size: 14px; font-weight: 600; text-decoration: none; padding: 12px 24px; border-radius: 8px; text-align: center; margin-right: 12px; margin-bottom: 8px;">
            Book an Inspection
        </a>
        <a href="{{ $frontendUrl }}/news" target="_blank"
            style="display: inline-block; background-color: #f3f4f6; color: #374151; font-size: 14px; font-weight: 600; text-decoration: none; padding: 12px 20px; border-radius: 8px; text-align: center; margin-bottom: 8px;">
            Touring Guides &rarr;
        </a>
    </div>

    <p style="margin: 0; font-size: 12px; line-height: 1.5; color: #9ca3af;">
        You can unsubscribe at any time by clicking <a href="{{ $unsubUrl }}"
            style="color: #6b7280; text-decoration: underline;">here</a>.
    </p>
@endsection