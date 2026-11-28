@extends('emails.layout')
@section('title', 'New website inquiry')
@section('content')
    <h2 style="font-size:20px;color:#111827;">New inquiry received</h2>
    <p><strong>Name:</strong> {{ $inquiry->name }}<br>
    <strong>Email:</strong> {{ $inquiry->email }}<br>
    <strong>Phone:</strong> {{ $inquiry->phone ?: '—' }}<br>
    <strong>Subject:</strong> {{ $inquiry->subject }}</p>
    <p style="white-space:pre-line;background:#f6f8f8;padding:14px;border-radius:8px;">{{ $inquiry->message }}</p>
    <p style="font-size:12px;color:#6b7280;">Reply to this email to respond directly to the customer.</p>
@endsection
