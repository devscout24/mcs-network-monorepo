@extends('admin.layouts.app')

@section('title', 'Admin Users')
@section('page_title', 'Admin & Super Admin Logins')
@section('page_subtitle', 'Create and manage additional administrator accounts')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Create New Admin Login -->
    <div class="glass-panel rounded-3xl p-6 space-y-5 h-fit">
        <div>
            <h2 class="text-base font-bold text-white">Create Additional Login</h2>
            <p class="text-xs text-slate-400 mt-1">Add a new Super Admin or Admin user to access this portal.</p>
        </div>

        @if ($errors->any())
            <div class="p-3 rounded-xl bg-rose-500/10 border border-rose-500/30 text-rose-300 text-xs space-y-1">
                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        <form action="{{ route('admin.users.store') }}" method="POST" class="space-y-4">
            @csrf

            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1.5">Full Name</label>
                <input type="text" name="name" value="{{ old('name') }}" required placeholder="e.g. Sarah Jenkins"
                    class="w-full bg-obsidian-850 border border-white/10 rounded-xl px-4 py-2.5 text-sm text-white focus:outline-none focus:border-emerald-500">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1.5">Email Address</label>
                <input type="email" name="email" value="{{ old('email') }}" required placeholder="sarah@mcsnetwork.co.uk"
                    class="w-full bg-obsidian-850 border border-white/10 rounded-xl px-4 py-2.5 text-sm text-white focus:outline-none focus:border-emerald-500">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1.5">Role</label>
                <select name="role" required class="w-full bg-obsidian-850 border border-white/10 rounded-xl px-4 py-2.5 text-sm text-white focus:outline-none focus:border-emerald-500">
                    <option value="super_admin" {{ old('role') === 'super_admin' ? 'selected' : '' }}>Super Admin</option>
                    <option value="admin" {{ old('role') === 'admin' ? 'selected' : '' }}>Admin</option>
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1.5">Password (min 8 chars)</label>
                <input type="password" name="password" required minlength="8"
                    class="w-full bg-obsidian-850 border border-white/10 rounded-xl px-4 py-2.5 text-sm text-white focus:outline-none focus:border-emerald-500">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1.5">Confirm Password</label>
                <input type="password" name="password_confirmation" required minlength="8"
                    class="w-full bg-obsidian-850 border border-white/10 rounded-xl px-4 py-2.5 text-sm text-white focus:outline-none focus:border-emerald-500">
            </div>

            <button type="submit" class="w-full py-2.5 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs transition-colors shadow-lg shadow-emerald-600/20 cursor-pointer">
                Create Admin Account
            </button>
        </form>
    </div>

    <!-- Existing Admin Users Table -->
    <div class="lg:col-span-2 glass-panel rounded-3xl p-6 space-y-4">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-base font-bold text-white">Existing Admin Accounts ({{ $admins->count() }})</h2>
                <p class="text-xs text-slate-400 mt-0.5">Users with access to the Super Admin portal</p>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-white/10 text-slate-400 uppercase tracking-wider text-[10px]">
                        <th class="py-3 pr-4">User</th>
                        <th class="py-3 px-4">Role</th>
                        <th class="py-3 px-4">Status</th>
                        <th class="py-3 pl-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-white/5">
                    @foreach($admins as $adminUser)
                        <tr>
                            <td class="py-3.5 pr-4">
                                <div class="font-semibold text-white">{{ $adminUser->name }}</div>
                                <div class="text-[11px] text-slate-400 font-mono">{{ $adminUser->email }}</div>
                            </td>
                            <td class="py-3.5 px-4">
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider {{ $adminUser->role === 'super_admin' ? 'bg-emerald-500/15 text-emerald-400 border border-emerald-500/30' : 'bg-blue-500/15 text-blue-400 border border-blue-500/30' }}">
                                    {{ $adminUser->role }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4">
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase {{ $adminUser->is_active ? 'bg-emerald-500/10 text-emerald-400' : 'bg-rose-500/10 text-rose-400' }}">
                                    {{ $adminUser->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td class="py-3.5 pl-4 text-right">
                                @if($adminUser->id !== auth()->id())
                                    <div class="inline-flex items-center gap-2">
                                        <form action="{{ route('admin.users.toggle', $adminUser->id) }}" method="POST">
                                            @csrf
                                            <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-white/5 hover:bg-white/10 text-slate-300 text-[11px] font-semibold cursor-pointer">
                                                {{ $adminUser->is_active ? 'Deactivate' : 'Activate' }}
                                            </button>
                                        </form>
                                        <form action="{{ route('admin.users.destroy', $adminUser->id) }}" method="POST" onsubmit="return confirm('Delete this admin account?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-rose-500/10 hover:bg-rose-500/20 text-rose-400 text-[11px] font-semibold cursor-pointer">
                                                Delete
                                            </button>
                                        </form>
                                    </div>
                                @else
                                    <span class="text-[11px] text-slate-500 italic">Current session</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
