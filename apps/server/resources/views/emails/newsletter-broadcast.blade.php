@extends('emails.layout')

@php
    $frontendUrl = rtrim(config('services.frontend_url'), '/');
    $unsubUrl = $unsubscribeUrl ?? ($frontendUrl . '/newsletter/unsubscribe');
@endphp

@section('title', $campaign->subject . ' - MCS Network')
@if(!empty($campaign->preview_text))
    @section('preheader', $campaign->preview_text)
@endif
@section('footer_reason', 'You received this email because you subscribed to the MCS Network newsletter.')

@section('content')
    <h1 style="margin: 0 0 20px 0; font-size: 24px; font-weight: 700; color: #111827; line-height: 1.3;">
        {{ $campaign->subject }}
    </h1>

    <div style="font-size: 14.5px; line-height: 1.7; color: #374151; margin-bottom: 24px;">
        @if(str_contains($campaign->content, '<p>') || str_contains($campaign->content, '<br>') || str_contains($campaign->content, '<div>'))
            {!! $campaign->content !!}
        @else
            {!! nl2br(e($campaign->content)) !!}
        @endif
    </div>

    @if(!empty($campaign->cta_text) && !empty($campaign->cta_url))
        <div style="margin: 28px 0 24px 0;">
            <a href="{{ $campaign->cta_url }}" target="_blank" style="display: inline-block; background-color: #16a34a; color: #ffffff; font-size: 14px; font-weight: 600; text-decoration: none; padding: 12px 24px; border-radius: 8px; text-align: center;">
                {{ $campaign->cta_text }} &rarr;
            </a>
        </div>
    @endif

    <div style="padding-top: 20px; border-top: 1px solid #e5e7eb; font-size: 13px; color: #6b7280; line-height: 1.6;">
        Safe travels,<br>
        <strong style="color: #111827;">The MCS Network Editorial Team</strong>
    </div>

    <div style="margin-top: 16px; font-size: 11.5px; color: #9ca3af;">
        <a href="{{ $unsubUrl }}" style="color: #9ca3af; text-decoration: underline;">Unsubscribe from this list</a>
    </div>
@endsection
