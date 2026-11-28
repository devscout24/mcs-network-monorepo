<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Mail\NewsletterBroadcastMail;
use App\Models\ContactMessage;
use App\Models\NewsletterCampaign;
use App\Models\Subscriber;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminInquiryWebController extends Controller
{
    /**
     * List customer inquiries.
     */
    public function inquiries(Request $request)
    {
        $status = $request->get('status', 'all');
        $query = ContactMessage::latest();

        if ($status === 'resolved') {
            $query->where('is_resolved', true);
        } elseif ($status === 'unresolved') {
            $query->where('is_resolved', false);
        }

        $inquiries = $query->paginate(15)->withQueryString();
        return view('admin.inquiries', compact('inquiries', 'status'));
    }

    /**
     * Toggle resolved status of inquiry.
     */
    public function resolveInquiry(int $id)
    {
        $inquiry = ContactMessage::findOrFail($id);
        $newStatus = !$inquiry->is_resolved;
        $inquiry->update([
            'is_resolved' => $newStatus,
            'resolved_at' => $newStatus ? now() : null,
        ]);

        return back()->with('success', $newStatus ? 'Inquiry marked as resolved.' : 'Inquiry marked as unresolved.');
    }

    /**
     * Delete customer inquiry.
     */
    public function deleteInquiry(int $id)
    {
        ContactMessage::findOrFail($id)->delete();
        return back()->with('success', 'Inquiry deleted successfully.');
    }

    /**
     * View newsletter subscribers and past campaigns.
     */
    public function subscribers()
    {
        $subscribers = Subscriber::latest()->paginate(20);
        $campaigns = NewsletterCampaign::with('sender')->latest()->take(10)->get();
        $stats = [
            'total' => Subscriber::count(),
            'active' => Subscriber::where('is_active', true)->count(),
            'unsubscribed' => Subscriber::where('is_active', false)->count(),
            'campaigns_count' => NewsletterCampaign::count(),
        ];

        return view('admin.subscribers', compact('subscribers', 'campaigns', 'stats'));
    }

    /**
     * Broadcast newsletter to all active subscribers.
     */
    public function broadcastNewsletter(Request $request)
    {
        $validated = $request->validate([
            'subject' => ['required', 'string', 'max:255'],
            'preview_text' => ['nullable', 'string', 'max:255'],
            'content' => ['required', 'string'],
            'cta_text' => ['nullable', 'string', 'max:100'],
            'cta_url' => ['nullable', 'url', 'max:500'],
        ]);

        $activeSubscribersCount = Subscriber::where('is_active', true)->count();
        if ($activeSubscribersCount === 0) {
            return back()->with('error', 'There are no active newsletter subscribers to send to.');
        }

        $campaign = NewsletterCampaign::create([
            'subject' => $validated['subject'],
            'preview_text' => $validated['preview_text'] ?? null,
            'content' => $validated['content'],
            'cta_text' => $validated['cta_text'] ?? null,
            'cta_url' => $validated['cta_url'] ?? null,
            'recipient_count' => 0,
            'status' => 'sent',
            'sent_by' => Auth::id(),
            'sent_at' => now(),
        ]);

        $dispatchedCount = 0;
        Subscriber::where('is_active', true)->chunk(100, function ($subscribers) use ($campaign, &$dispatchedCount) {
            foreach ($subscribers as $subscriber) {
                Mail::to($subscriber->email)->queue(new NewsletterBroadcastMail($subscriber, $campaign));
                $dispatchedCount++;
            }
        });

        $campaign->update(['recipient_count' => $dispatchedCount]);

        return back()->with('success', "Newsletter campaign \"{$campaign->subject}\" queued successfully for {$dispatchedCount} active subscribers!");
    }

    /**
     * Send test preview email for newsletter.
     */
    public function sendTestNewsletter(Request $request)
    {
        $validated = $request->validate([
            'test_email' => ['required', 'email'],
            'subject' => ['required', 'string', 'max:255'],
            'preview_text' => ['nullable', 'string', 'max:255'],
            'content' => ['required', 'string'],
            'cta_text' => ['nullable', 'string', 'max:100'],
            'cta_url' => ['nullable', 'url', 'max:500'],
        ]);

        $campaign = new NewsletterCampaign([
            'subject' => '[PREVIEW] ' . $validated['subject'],
            'preview_text' => $validated['preview_text'] ?? null,
            'content' => $validated['content'],
            'cta_text' => $validated['cta_text'] ?? null,
            'cta_url' => $validated['cta_url'] ?? null,
        ]);

        $mockSub = new Subscriber([
            'id' => 0,
            'email' => $validated['test_email'],
            'is_active' => true,
        ]);

        try {
            Mail::to($validated['test_email'])->send(new NewsletterBroadcastMail($mockSub, $campaign));
            return back()->with('success', "Test preview email successfully sent to {$validated['test_email']}!");
        } catch (\Exception $e) {
            return back()->with('error', "Failed to send test email: " . $e->getMessage());
        }
    }

    /**
     * Export subscribers as streaming CSV file.
     */
    public function exportSubscribers(): StreamedResponse
    {
        $subscribers = Subscriber::all();

        return response()->streamDownload(function () use ($subscribers) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['ID', 'Email', 'Status', 'Subscribed At']);

            foreach ($subscribers as $sub) {
                fputcsv($handle, [$sub->id, $sub->email, $sub->is_active ? 'Active' : 'Unsubscribed', $sub->created_at]);
            }

            fclose($handle);
        }, 'mcs_newsletter_subscribers_' . date('Y-m-d') . '.csv', [
            'Content-Type' => 'text/csv',
        ]);
    }
}
