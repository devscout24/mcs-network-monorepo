<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminUserWebController extends Controller
{
    public function index(): View
    {
        $admins = User::whereIn('role', ['admin', 'super_admin'])
            ->orderByDesc('created_at')
            ->get();

        return view('admin.users', compact('admins'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'role' => ['required', Rule::in(['admin', 'super_admin'])],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        User::create([
            'name' => $validated['name'],
            'email' => strtolower(trim($validated['email'])),
            'role' => $validated['role'],
            'password' => Hash::make($validated['password']),
            'is_active' => true,
        ]);

        return back()->with('success', "Admin account created for {$validated['email']}.");
    }

    public function toggleActive(int $id, Request $request): RedirectResponse
    {
        $user = User::whereIn('role', ['admin', 'super_admin'])->findOrFail($id);

        if ($user->id === $request->user()->id) {
            return back()->with('error', 'You cannot deactivate your own active account.');
        }

        $user->update(['is_active' => !$user->is_active]);

        return back()->with('success', "{$user->name} is now " . ($user->is_active ? 'active' : 'inactive') . '.');
    }

    public function destroy(int $id, Request $request): RedirectResponse
    {
        $user = User::whereIn('role', ['admin', 'super_admin'])->findOrFail($id);

        if ($user->id === $request->user()->id) {
            return back()->with('error', 'You cannot delete your own active account.');
        }

        $user->delete();

        return back()->with('success', 'Admin account deleted.');
    }
}
