@extends('admin.layouts.app')

@section('title', 'Payout Approvals')
@section('page_title', 'Payouts & Banking Approvals')
@section('page_subtitle', 'Engineer fund withdrawals, BACS wire confirmations, and financial disbursement ledger')

@section('content')
<div class="space-y-6">
    <div class="glass-panel rounded-3xl overflow-hidden border border-white/5">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead>
                    <tr class="border-b border-white/5 bg-white/[0.01] text-slate-400 uppercase tracking-wider text-[10px]">
                        <th class="p-4 font-semibold">Request ID</th>
                        <th class="p-4 font-semibold">Engineer</th>
                        <th class="p-4 font-semibold">Bank Account</th>
                        <th class="p-4 font-semibold">Withdrawal Amount</th>
                        <th class="p-4 font-semibold">Status & Audit</th>
                        <th class="p-4 font-semibold">Date Requested</th>
                        <th class="p-4 font-semibold text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-white/5">
                    @forelse($payouts as $p)
                        <tr class="hover:bg-white/[0.02] transition-colors">
                            <td class="p-4 font-mono font-bold text-slate-300">
                                #PAY-{{ str_pad($p->id, 5, '0', STR_PAD_LEFT) }}
                            </td>
                            <td class="p-4">
                                @if($p->engineer && $p->engineer->user)
                                    <a href="{{ route('admin.engineers.show', $p->engineer->id) }}" class="font-bold text-white text-sm hover:text-emerald-400 transition-colors flex items-center gap-1.5">
                                        {{ $p->engineer->user->name }}
                                        <svg class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path></svg>
                                    </a>
                                    <div class="text-[11px] text-slate-400 font-mono">Wallet Bal: £{{ number_format($p->engineer->balance ?? 0, 2) }}</div>
                                @else
                                    <span class="text-slate-500">Unknown Engineer</span>
                                @endif
                            </td>
                            <td class="p-4 font-mono">
                                <div class="text-slate-200 font-semibold">{{ $p->paymentMethod->bank_name ?? 'UK Commercial Bank' }}</div>
                                <div class="text-[10px] text-slate-400">
                                    Sort: {{ $p->paymentMethod->sort_code ?? '**-**-**' }} • Acc: {{ $p->paymentMethod->account_number ?? '••••••••' }}
                                </div>
                                @if($p->paymentMethod && $p->paymentMethod->account_name)
                                    <div class="text-[9px] text-slate-500">{{ $p->paymentMethod->account_name }}</div>
                                @endif
                            </td>
                            <td class="p-4 font-mono font-bold text-emerald-400 text-sm">
                                £{{ number_format($p->amount, 2) }}
                            </td>
                            <td class="p-4">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase {{ in_array($p->status, ['approved', 'processed']) ? 'bg-emerald-500/20 text-emerald-400 border border-emerald-500/30' : ($p->status === 'rejected' ? 'bg-rose-500/20 text-rose-400 border border-rose-500/30' : 'bg-amber-500/20 text-amber-400 border border-amber-500/30') }}">
                                    {{ $p->status }}
                                </span>
                                @if($p->admin_notes)
                                    <div class="text-[10px] text-slate-400 font-mono mt-1 max-w-xs truncate" title="{{ $p->admin_notes }}">
                                        {{ $p->admin_notes }}
                                    </div>
                                @endif
                            </td>
                            <td class="p-4 text-slate-400 font-mono text-[11px] whitespace-nowrap">
                                {{ $p->created_at->format('d M Y') }}
                                <div class="text-[9px] text-slate-500">{{ $p->created_at->format('H:i') }}</div>
                            </td>
                            <td class="p-4 text-right">
                                @if($p->status === 'pending')
                                    <div class="flex items-center justify-end gap-2">
                                        <form action="{{ route('admin.payouts.approve', $p->id) }}" method="POST">
                                            @csrf
                                            <input type="hidden" name="transfer_reference" value="BACS-{{ strtoupper(Str::random(6)) }}">
                                            <button type="submit" onclick="return confirm('Approve payout of £{{ number_format($p->amount, 2) }} for {{ $p->engineer->user->name ?? 'engineer' }}?')"
                                                    class="px-3 py-1.5 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-bold text-xs flex items-center gap-1 cursor-pointer shadow-md shadow-emerald-500/20">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                                                Approve BACS
                                            </button>
                                        </form>

                                        <form action="{{ route('admin.payouts.reject', $p->id) }}" method="POST">
                                            @csrf
                                            <button type="submit" onclick="return confirm('Reject payout request? Funds will be returned to engineer balance.')"
                                                    class="px-3 py-1.5 rounded-xl bg-rose-500/10 hover:bg-rose-500/20 text-rose-400 border border-rose-500/20 text-xs font-semibold cursor-pointer">
                                                Reject
                                            </button>
                                        </form>
                                    </div>
                                @else
                                    <span class="text-slate-400 text-xs font-mono">Disbursed</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="p-8 text-center text-slate-400">No payout requests found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="p-4 border-t border-white/5">
            {{ $payouts->links() }}
        </div>
    </div>
</div>
@endsection
