<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class UserManagementController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'role' => ['required', Rule::in(['admin', 'staff'])],
            'password' => ['required', 'string', 'min:8'],
        ]);

        User::create($validated);

        return back()->with('success', ['message' => 'User created successfully.']);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'role' => ['required', Rule::in(['admin', 'staff'])],
            'password' => ['nullable', 'string', 'min:8'],
        ]);

        if (! filled($validated['password'] ?? null)) {
            unset($validated['password']);
        }

        $user->update($validated);

        return back()->with('success', ['message' => 'User updated successfully.']);
    }

    public function destroy(User $user): RedirectResponse
    {
        $currentUser = Auth::user();

        if ($currentUser?->id === $user->id && $user->isAdmin()) {
            $adminCount = User::where('role', 'admin')->count();

            if ($adminCount <= 1) {
                return back()->withErrors(['user' => 'You must assign another admin before deleting your own account.']);
            }
        }

        $user->delete();

        return back()->with('success', ['message' => 'User deleted successfully.']);
    }

    public function batchDestroy(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
        ]);

        $currentUser = Auth::user();
        $adminCount = User::where('role', 'admin')->count();

        if ($currentUser?->id && in_array($currentUser->id, $validated['ids'])) {
            if ($adminCount <= 1) {
                return back()->withErrors(['user' => 'You must assign another admin before deleting your own account.']);
            }
        }

        User::whereIn('id', $validated['ids'])->delete();

        return back()->with('success', ['message' => 'Users deleted successfully.']);
    }
}
