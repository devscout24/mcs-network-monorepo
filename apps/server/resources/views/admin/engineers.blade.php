@extends('admin.layouts.app')

@section('title', 'Engineers Roster')
@section('page_title', 'Engineers Roster')
@section('page_subtitle', 'Certified mobile servicing partners and verification credentials across the UK')

@section('content')
<div class="space-y-6">
    <!-- Filter Bar -->
    <div class="flex flex-col sm:flex-row items-center justify-between gap-4">
        <form action="{{ route('admin.engineers') }}" method="GET" class="flex items-center gap-3 w-full sm:w-auto">
            <input type="text" name="search" value="{{ $search }}" placeholder="Search engineer name, email, postcode..."
                   class="w-full sm:w-80 bg-obsidian-800 border border-white/10 rounded-xl px-4 py-2 text-xs text-white placeholder-slate-500 focus:outline-none focus:border-emerald-500">
            <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-bold text-xs cursor-pointer">
                Search
            </button>
        </form>

        <div class="flex items-center gap-2">
            @foreach(['all' => 'All', 'active' => 'Active', 'suspended' => 'Suspended'] as $stKey => $stLabel)
                <a href="{{ route('admin.engineers', ['status' => $stKey, 'search' => $search]) }}"
                   class="px-3 py-1.5 rounded-xl text-xs font-semibold capitalize transition-all {{ $status === $stKey ? 'bg-slate-700 text-white' : 'text-slate-400 hover:text-white' }}">
                    {{ $stLabel }}
                </a>
            @endforeach
        </div>
    </div>

    <!-- Engineers Table -->
    <div class="glass-panel rounded-3xl overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-white/5 bg-white/[0.01] text-slate-400 uppercase tracking-wider text-[10px]">
                        <th class="p-4 font-semibold">Engineer</th>
                        <th class="p-4 font-semibold">Base Location</th>
                        <th class="p-4 font-semibold">Coverage</th>
                        <th class="p-4 font-semibold">Certifications</th>
                        <th class="p-4 font-semibold">Rating</th>
                        <th class="p-4 font-semibold">Jobs Completed</th>
                        <th class="p-4 font-semibold">Unwithdrawn Balance</th>
                        <th class="p-4 font-semibold">Status</th>
                        <th class="p-4 font-semibold text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-white/5">
                    @forelse($engineers as $eng)
                        <tr class="hover:bg-white/[0.02] transition-colors">
                            <td class="p-4">
                                <a href="{{ route('admin.engineers.show', $eng->id) }}" class="font-bold text-white text-sm hover:text-emerald-400 transition-colors flex items-center gap-1.5">
                                    {{ $eng->user->name ?? 'Engineer' }}
                                    <svg class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path></svg>
                                </a>
                                <div class="text-[11px] text-slate-400">{{ $eng->user->email ?? '' }} • {{ $eng->user->phone ?? 'No phone' }}</div>
                            </td>
                            <td class="p-4 font-mono font-bold text-emerald-400">{{ $eng->postcode }}</td>
                            <td class="p-4 text-slate-300 font-mono">{{ $eng->service_radius_miles ?? 30 }} miles</td>
                            <td class="p-4">
                                <div class="flex flex-wrap gap-1">
                                    @if(!empty($eng->qualifications) && is_array($eng->qualifications))
                                        @foreach(array_slice($eng->qualifications, 0, 2) as $qual)
                                            <span class="px-2 py-0.5 rounded bg-emerald-500/15 text-emerald-400 text-[10px] font-semibold">{{ $qual }}</span>
                                        @endforeach
                                    @else
                                        <span class="px-2 py-0.5 rounded bg-blue-500/15 text-blue-400 text-[10px] font-semibold">Standard Inspection</span>
                                    @endif
                                </div>
                            </td>
                            <td class="p-4">
                                @if($eng->average_rating > 0)
                                    <div class="flex items-center gap-1 text-amber-400 font-bold font-mono">
                                        <svg class="w-3.5 h-3.5 fill-current" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"></path></svg>
                                        {{ number_format($eng->average_rating, 2) }}
                                    </div>
                                @else
                                    <span class="text-slate-500 font-mono text-[11px]">— (New)</span>
                                @endif
                            </td>
                            <td class="p-4 font-mono text-slate-200">{{ $eng->jobs_completed ?? 0 }}</td>
                            <td class="p-4 font-mono font-bold text-white">£{{ number_format($eng->balance ?? 0, 2) }}</td>
                            <td class="p-4">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold capitalize {{ $eng->status === 'active' ? 'bg-emerald-500/20 text-emerald-400' : 'bg-rose-500/20 text-rose-400' }}">
                                    {{ $eng->status }}
                                </span>
                            </td>
                            <td class="p-4 text-right">
                                <div class="flex items-center justify-end gap-2">
                                    <a href="{{ route('admin.engineers.show', $eng->id) }}"
                                       class="px-2.5 py-1 rounded-lg bg-white/5 hover:bg-white/10 text-white text-xs font-medium transition-colors">
                                        View Profile
                                    </a>
                                    <form action="{{ route('admin.engineers.status', $eng->id) }}" method="POST" class="inline">
                                        @csrf
                                        <input type="hidden" name="status" value="{{ $eng->status === 'active' ? 'suspended' : 'active' }}">
                                        <button type="submit" onclick="return confirm('Toggle status for {{ $eng->user->name ?? 'engineer' }}?')"
                                                class="px-2.5 py-1 rounded-lg text-xs font-semibold transition-colors cursor-pointer {{ $eng->status === 'active' ? 'bg-rose-500/10 hover:bg-rose-500/20 text-rose-400 border border-rose-500/20' : 'bg-emerald-500/10 hover:bg-emerald-500/20 text-emerald-400 border border-emerald-500/20' }}">
                                            {{ $eng->status === 'active' ? 'Suspend' : 'Activate' }}
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="p-8 text-center text-slate-400">No engineers found matching query.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="p-4 border-t border-white/5">
            {{ $engineers->links() }}
        </div>
    </div>
</div>
@endsection
