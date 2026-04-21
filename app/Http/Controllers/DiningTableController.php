<?php

namespace App\Http\Controllers;

use App\Models\DiningTable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DiningTableController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'seats' => ['required', 'integer', 'min:1'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        DiningTable::create([
            ...$validated,
            'is_active' => $validated['is_active'] ?? true,
        ]);

        return back()->with('success', ['message' => 'Dining table added successfully.']);
    }

    public function update(Request $request, DiningTable $table): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'seats' => ['required', 'integer', 'min:1'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $table->update([
            ...$validated,
            'is_active' => $validated['is_active'] ?? false,
        ]);

        return back()->with('success', ['message' => 'Dining table updated successfully.']);
    }

    public function destroy(DiningTable $table): RedirectResponse
    {
        $table->delete();

        return back()->with('success', ['message' => 'Dining table deleted successfully.']);
    }

    public function batchDestroy(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
        ]);

        DiningTable::whereIn('id', $validated['ids'])->delete();

        return back()->with('success', ['message' => 'Tables deleted successfully.']);
    }
}
