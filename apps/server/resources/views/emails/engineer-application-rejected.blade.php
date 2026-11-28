@extends('emails.layout')

@php
    $firstName = explode(' ', trim($application->name ?? 'Applicant'))[0];
@endphp

@section('title', 'Application Status Update - MCS Network')
@section('preheader', "Update regarding your application to join the MCS Network engineer team.")
@section('footer_reason', 'You are receiving this update because you submitted an engineer application to MCS Network.')

@section('content')
    <h1 style="margin: 0 0 16px 0; font-size: 24px; font-weight: 700; color: #111827; line-height: 1.3;">
        Application status update
    </h1>

    <p style="margin: 0 0 20px 0; font-size: 14px; line-height: 1.6; color: #374151;">
        Dear {{ $application->name }}, thank you for your interest in joining the MCS Network engineer team.
    </p>

    <p style="margin: 0 0 20px 0; font-size: 14px; line-height: 1.6; color: #374151;">
        After careful consideration of your application alongside our current territorial capacity and qualification requirements in <strong>{{ $application->postcode }}</strong>, we are unable to progress your application at this time.
    </p>

    @if(!empty($rejectionReason))
        <div style="background-color: #fef2f2; border: 1px solid #fecaca; border-left: 4px solid #dc2626; border-radius: 8px; padding: 16px 18px; margin-bottom: 24px;">
            <div style="font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; color: #991b1b; margin-bottom: 4px;">
                Feedback Notes:
            </div>
            <div style="font-size: 13px; line-height: 1.5; color: #7f1d1d;">
                {!! nl2br(e($rejectionReason)) !!}
            </div>
        </div>
    @endif

    <p style="margin: 0 0 16px 0; font-size: 14px; line-height: 1.6; color: #374151;">
        We keep approved candidate profiles on record for 6 months. Should network demand expand in your service territory, our recruitment team will reach out directly.
    </p>

    <p style="margin: 0; font-size: 13px; line-height: 1.6; color: #6b7280;">
        We wish you continued success with your mobile leisure vehicle business. If you have questions, reply directly to this email.
    </p>
@endsection
