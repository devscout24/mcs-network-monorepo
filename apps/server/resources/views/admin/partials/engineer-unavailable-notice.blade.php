{{-- Shown when the engineer requested via QR / direct link was unavailable. Expects $job. --}}
@if($job && $job->requestedEngineerWasUnavailable())
    <div class="p-4 rounded-2xl bg-amber-500/10 border border-amber-500/20 text-xs space-y-1.5">
        <div class="font-bold text-amber-300">
            @if($job->auto_reassigned_at)
                Requested engineer unavailable — nearby engineer assigned automatically
            @elseif($job->engineer)
                Requested engineer unavailable — assigned by admin
            @else
                Requested engineer unavailable — no nearby engineer was free, please assign one
            @endif
        </div>
        <div class="text-slate-300">Customer requested: <span class="font-semibold text-white">{{ $job->referredEngineer?->user?->name ?? 'Engineer no longer on the system' }}</span></div>
        <div class="text-slate-300">Reason: <span class="text-white">{{ $job->referred_unavailable_reason }}</span></div>
        <div class="text-slate-300">Now with: <span class="font-semibold text-white">{{ $job->engineer?->user?->name ?? 'Nobody yet' }}</span></div>
        @if($job->auto_reassigned_at)
            <div class="text-slate-400">Reassigned automatically on {{ $job->auto_reassigned_at->timezone('Europe/London')->format('j M Y, H:i') }}</div>
        @endif
    </div>
@endif
