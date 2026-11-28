@extends('emails.layout')

@php
    $engineerName = $payoutRequest->engineer->user->name ?? 'Engineer';
    $amountFormatted = number_format((float) ($payoutRequest->amount ?: 0), 2);
    $processedDate = $payoutRequest->processed_at ? $payoutRequest->processed_at->format('l, j F Y H:i') : now()->format('l, j F Y');
    $bankName = $payoutRequest->paymentMethod?->bank_name ?? 'Bank Account on file';
    $accountMasked = $payoutRequest->paymentMethod?->account_number_last4 ? '•••• ' . $payoutRequest->paymentMethod->account_number_last4 : 'Bank Account on file';
@endphp

@section('title', 'Payout Sent - MCS Network')
@section('preheader', "Your payout of £{$amountFormatted} has been processed and sent to your bank account.")
@section('footer_reason', 'You are receiving this email as a registered certified engineer with MCS Network.')

@section('content')
    <div style="display: inline-block; padding: 4px 12px; background-color: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 9999px; color: #16a34a; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 16px;">
        Payout Processed
    </div>

    <h1 style="margin: 0 0 16px 0; font-size: 24px; font-weight: 700; color: #111827; line-height: 1.3;">
        Your payout has been transferred
    </h1>

    <p style="margin: 0 0 20px 0; font-size: 14px; line-height: 1.6; color: #374151;">
        Hi {{ $engineerName }}, your withdrawal request has been approved and processed by our finance team. Funds have been sent via UK Faster Payments to your nominated bank account.
    </p>

    <!-- Details Card -->
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color: #f8fafc; border: 1px solid #e5e7eb; border-radius: 12px; margin: 0 0 24px 0; overflow: hidden;">
        <tr>
            <td style="padding: 20px 24px;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="font-size: 14px; line-height: 1.6;">
                    <tr>
                        <td style="padding: 6px 0; color: #6b7280; width: 40%;">Transfer Reference</td>
                        <td style="padding: 6px 0; color: #111827; font-weight: 700; font-family: monospace; text-align: right;">{{ $payoutRequest->reference_number }}</td>
                    </tr>
                    <tr>
                        <td style="padding: 6px 0; color: #6b7280;">Date Processed</td>
                        <td style="padding: 6px 0; color: #111827; font-weight: 600; text-align: right;">{{ $processedDate }}</td>
                    </tr>
                    <tr>
                        <td style="padding: 6px 0; color: #6b7280;">Bank Destination</td>
                        <td style="padding: 6px 0; color: #111827; font-weight: 600; text-align: right;">{{ $bankName }} ({{ $accountMasked }})</td>
                    </tr>
                    <tr>
                        <td style="padding: 6px 0; color: #6b7280; border-top: 1px solid #e5e7eb; padding-top: 10px;">Amount Transferred</td>
                        <td style="padding: 6px 0; color: #16a34a; font-weight: 700; font-size: 17px; text-align: right; border-top: 1px solid #e5e7eb; padding-top: 10px;">&pound;{{ $amountFormatted }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <p style="margin: 0 0 24px 0; font-size: 13.5px; line-height: 1.55; color: #6b7280;">
        Transfers typically arrive within 2 hours, though exact clearance timing depends on your receiving bank.
    </p>

    <p style="margin: 0; font-size: 13px; line-height: 1.6; color: #6b7280;">
        Have questions regarding your balance or payout ledger? Contact <a href="mailto:{{ \App\Support\Company::email() }}" style="color: #16a34a; text-decoration: none;">{{ \App\Support\Company::email() }}</a>.
    </p>
@endsection
