<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Mail\NewsletterBroadcastMail;
use App\Models\ContactMessage;
use App\Models\NewsletterCampaign;
use App\Models\Subscriber;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminInquiryController extends Controller
{
    /**
     * List customer contact messages / inquiries.
     */
    public function contacts(Request $request): JsonResponse
    {
        $query = ContactMessage::query()->orderByDesc('created_at');

        if ($request->has('is_resolved')) {
            $query->where('is_resolved', filter_var($request->query('is_resolved'), FILTER_VALIDATE_BOOLEAN));
        }

        if ($request->has('search')) {
            $s = $request->query('search');
            $query->where(function ($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                  ->orWhere('email', 'like', "%{$s}%")
                  ->orWhere('subject', 'like', "%{$s}%")
                  ->orWhere('message', 'like', "%{$s}%");
            });
        }

        $messages = $query->paginate($request->query('per_page', 15));

        return $this->paginatedResponse($messages, 'Contact messages retrieved.');
    }

    /**
     * Mark contact inquiry as resolved/unresolved.
     */
    public function resolveContact(int $id, Request $request): JsonResponse
    {
        $message = ContactMessage::find($id);

        if (!$message) {
            return $this->errorResponse('Contact message not found.', 404);
        }

        $isResolved = $request->boolean('is_resolved', true);
        $message->update([
            'is_resolved' => $isResolved,
            'resolved_at' => $isResolved ? now() : null,
        ]);

        return $this->successResponse(
            $message,
            $isResolved ? 'Contact message marked as resolved.' : 'Contact message marked as unresolved.'
        );
    }

    /**
     * Delete contact inquiry.
     */
    public function deleteContact(int $id): JsonResponse
    {
        $message = ContactMessage::find($id);

        if (!$message) {
            return $this->errorResponse('Contact message not found.', 404);
        }

        $message->delete();

        return $this->successResponse(null, 'Contact message deleted successfully.');
    }

    /**
     * List newsletter subscribers.
     */
    public function subscribers(Request $request): JsonResponse
    {
        $query = Subscriber::query()->orderByDesc('created_at');

        if ($request->has('is_active')) {
            $query->where('is_active', filter_var($request->query('is_active'), FILTER_VALIDATE_BOOLEAN));
        }

        $subscribers = $query->paginate($request->query('per_page', 20));

        return $this->paginatedResponse($subscribers, 'Newsletter subscribers retrieved.');
    }

    /**
     * Export newsletter subscribers as a downloadable CSV stream.
     */
    public function exportSubscribers(): StreamedResponse
    {
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="mcs_subscribers_' . date('Y-m-d') . '.csv"',
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        return response()->stream(function () {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['ID', 'Email Address', 'Is Active', 'Subscribed Date']);

            Subscriber::orderByDesc('created_at')->chunk(500, function ($subscribers) use ($handle) {
                foreach ($subscribers as $subscriber) {
                    fputcsv($handle, [
                        $subscriber->id,
                        $subscriber->email,
                        $subscriber->is_active ? 'Yes' : 'No',
                        $subscriber->created_at->toDateTimeString(),
                    ]);
                }
            });

            fclose($handle);
        }, 200, $headers);
    }

    /**
     * Broadcast a newsletter campaign to all active subscribers.
     */
    public function broadcastNewsletter(Request $request): JsonResponse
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
            return $this->errorResponse('There are no active newsletter subscribers to send to.', 422);
        }

        $campaign = NewsletterCampaign::create([
            'subject' => $validated['subject'],
            'preview_text' => $validated['preview_text'] ?? null,
            'content' => $validated['content'],
            'cta_text' => $validated['cta_text'] ?? null,
            'cta_url' => $validated['cta_url'] ?? null,
            'recipient_count' => 0,
            'status' => 'sent',
            'sent_by' => $request->user()?->id,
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

        return $this->successResponse([
            'campaign' => $campaign,
            'dispatched_count' => $dispatchedCount,
        ], "Newsletter campaign broadcast successfully queued for {$dispatchedCount} active subscribers.");
    }
}
