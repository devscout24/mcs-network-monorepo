<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Mail\PayoutProcessedMail;
use App\Models\Earning;
use App\Models\PayoutRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class AdminPayoutWebController extends Controller
{
    /**
     * List engineer payout withdrawal requests.
     */
    public function payouts(Request $request)
    {
        $payouts = PayoutRequest::with(['engineer.user', 'paymentMethod'])->latest()->paginate(15);
        return view('admin.payouts', compact('payouts'));
    }

    /**
     * Approve payout withdrawal, mark earnings paid, and email engineer.
     */
    public function approvePayout(Request $request, int $id)
    {
        $payout = PayoutRequest::with('engineer.user')->findOrFail($id);

        if ($payout->status !== 'pending') {
            return back()->with('error', 'This payout request has already been processed.');
        }

        $ref = $request->get('transfer_reference', 'BACS-' . strtoupper(Str::random(6)));

        DB::transaction(function () use ($payout, $ref) {
            $payout->update([
                'status' => 'approved',
                'processed_at' => now(),
                'admin_notes' => 'Transfer reference: ' . $ref,
            ]);

            // Deduct available earnings by marking them as paid up to payout amount
            $remaining = (float) $payout->amount;
            $availableEarnings = Earning::where('engineer_id', $payout->engineer_id)
                ->where('status', 'available')
                ->orderBy('created_at')
                ->get();

            foreach ($availableEarnings as $earning) {
                if ($remaining <= 0) {
                    break;
                }

                $earning->update([
                    'status' => 'paid',
                    'paid_at' => now(),
                ]);

                $remaining -= (float) $earning->net_amount;
            }

            try {
                if ($payout->engineer?->user?->email) {
                    Mail::to($payout->engineer->user->email)->send(new PayoutProcessedMail($payout));
                }
            } catch (\Exception $e) {
                Log::warning("Failed to dispatch PayoutProcessedMail for payout #{$payout->id}: " . $e->getMessage());
            }

            Log::info('Payout approved by admin', [
                'payout_id' => $payout->id,
                'engineer_id' => $payout->engineer_id,
                'amount' => (float) $payout->amount,
                'reference' => $ref,
            ]);
        });

        return back()->with('success', "Payout #{$payout->id} approved with reference {$ref}.");
    }

    /**
     * Reject payout withdrawal.
     */
    public function rejectPayout(Request $request, int $id)
    {
        $payout = PayoutRequest::findOrFail($id);
        $reason = $request->get('rejection_reason', 'Bank details could not be validated.');

        DB::transaction(function () use ($payout, $reason) {
            $payout->update([
                'status' => 'rejected',
                'admin_notes' => 'Rejected: ' . $reason,
                'processed_at' => now(),
            ]);

            Log::info('Payout rejected by admin', [
                'payout_id' => $payout->id,
                'engineer_id' => $payout->engineer_id,
                'amount' => (float) $payout->amount,
                'reason' => $reason,
            ]);
        });

        return back()->with('info', "Payout #{$payout->id} rejected.");
    }
}
