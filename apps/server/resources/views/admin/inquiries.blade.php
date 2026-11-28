@extends('admin.layouts.app')

@section('title', 'Customer Inquiries')
@section('page_title', 'Customer Inquiries')
@section('page_subtitle', 'Public contact submissions, booking queries, and direct customer assistance requests')

@section('content')
<div class="space-y-6">
    <!-- Filter Tabs -->
    <div class="flex items-center gap-2 p-1.5 glass-panel rounded-2xl w-fit">
        <a href="{{ route('admin.inquiries', ['status' => 'all']) }}"
           class="px-4 py-2 rounded-xl text-xs font-semibold transition-all {{ $status === 'all' ? 'bg-emerald-500 text-slate-950 font-bold shadow-md shadow-emerald-500/20' : 'text-slate-400 hover:text-white hover:bg-white/5' }}">
            All Inquiries
        </a>
        <a href="{{ route('admin.inquiries', ['status' => 'unresolved']) }}"
           class="px-4 py-2 rounded-xl text-xs font-semibold transition-all {{ $status === 'unresolved' ? 'bg-amber-500 text-slate-950 font-bold shadow-md shadow-amber-500/20' : 'text-slate-400 hover:text-white hover:bg-white/5' }}">
            Pending / Unresolved
        </a>
        <a href="{{ route('admin.inquiries', ['status' => 'resolved']) }}"
           class="px-4 py-2 rounded-xl text-xs font-semibold transition-all {{ $status === 'resolved' ? 'bg-emerald-500 text-slate-950 font-bold shadow-md shadow-emerald-500/20' : 'text-slate-400 hover:text-white hover:bg-white/5' }}">
            Resolved
        </a>
    </div>

    <!-- Inquiries Table -->
    <div class="glass-panel rounded-3xl overflow-hidden border border-white/5">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead>
                    <tr class="border-b border-white/5 bg-white/[0.01] text-slate-400 uppercase tracking-wider text-[10px]">
                        <th class="p-4 font-semibold">Customer</th>
                        <th class="p-4 font-semibold">Subject</th>
                        <th class="p-4 font-semibold">Message</th>
                        <th class="p-4 font-semibold">Status</th>
                        <th class="p-4 font-semibold">Received</th>
                        <th class="p-4 font-semibold text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-white/5">
                    @forelse($inquiries as $inq)
                        <tr class="hover:bg-white/[0.02] transition-colors">
                            <td class="p-4">
                                <div class="font-bold text-white text-sm">{{ $inq->name }}</div>
                                <div class="text-[11px] text-slate-400 flex items-center gap-1 mt-0.5">
                                    <svg class="w-3 h-3 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path></svg>
                                    <a href="mailto:{{ $inq->email }}" class="hover:text-emerald-400 transition-colors">{{ $inq->email }}</a>
                                </div>
                                @if($inq->phone)
                                    <div class="text-[10px] text-slate-500 flex items-center gap-1 mt-0.5">
                                        <svg class="w-3 h-3 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"></path></svg>
                                        <a href="tel:{{ $inq->phone }}" class="hover:text-emerald-400 transition-colors">{{ $inq->phone }}</a>
                                    </div>
                                @endif
                            </td>
                            <td class="p-4 font-semibold text-slate-200">
                                <span class="px-2 py-0.5 rounded bg-white/5 border border-white/10 text-white text-[11px]">
                                    {{ $inq->subject ?? 'General Inquiry' }}
                                </span>
                            </td>
                            <td class="p-4 text-slate-300 max-w-sm">
                                <div class="bg-white/[0.02] p-3 rounded-xl border border-white/5 text-xs text-slate-300 leading-relaxed italic">
                                    "{{ $inq->message }}"
                                </div>
                            </td>
                            <td class="p-4">
                                @if($inq->is_resolved)
                                    <div>
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase bg-emerald-500/20 text-emerald-400 border border-emerald-500/30">
                                            Resolved
                                        </span>
                                        @if($inq->resolved_at)
                                            <div class="text-[9px] text-slate-500 font-mono mt-1">{{ $inq->resolved_at->format('d M, H:i') }}</div>
                                        @endif
                                    </div>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase bg-amber-500/20 text-amber-400 border border-amber-500/30">
                                        Pending
                                    </span>
                                @endif
                            </td>
                            <td class="p-4 text-slate-400 font-mono text-[11px] whitespace-nowrap">
                                {{ $inq->created_at->format('d M Y') }}
                                <div class="text-[9px] text-slate-500">{{ $inq->created_at->format('H:i') }}</div>
                            </td>
                            <td class="p-4 text-right">
                                <div class="flex items-center justify-end gap-2">
                                    <form action="{{ route('admin.inquiries.resolve', $inq->id) }}" method="POST">
                                        @csrf
                                        <button type="submit" 
                                                class="px-2.5 py-1 rounded-lg text-xs font-semibold transition-colors cursor-pointer {{ $inq->is_resolved ? 'bg-amber-500/10 hover:bg-amber-500/20 text-amber-400 border border-amber-500/20' : 'bg-emerald-500/10 hover:bg-emerald-500/20 text-emerald-400 border border-emerald-500/20' }}">
                                            {{ $inq->is_resolved ? 'Mark Unresolved' : 'Resolve' }}
                                        </button>
                                    </form>

                                    <form action="{{ route('admin.inquiries.delete', $inq->id) }}" method="POST">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" 
                                                data-confirm="Delete this inquiry message permanently? This action cannot be undone."
                                                data-confirm-title="Delete Customer Inquiry"
                                                data-confirm-variant="destructive"
                                                data-confirm-button="Delete Permanently"
                                                class="p-1 rounded-lg bg-rose-500/10 hover:bg-rose-500/20 text-rose-400 border border-rose-500/20 transition-colors cursor-pointer" title="Delete Inquiry">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="p-8 text-center text-slate-400">No customer inquiries found for this filter.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="p-4 border-t border-white/5">
            {{ $inquiries->links() }}
        </div>
    </div>
</div>
@endsection
