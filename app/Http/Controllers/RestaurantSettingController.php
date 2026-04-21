<?php

namespace App\Http\Controllers;

use App\Models\RestaurantSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class RestaurantSettingController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'shop_name' => ['required', 'string', 'max:255'],
            'phone_number' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'logo_path' => ['nullable', 'string', 'max:2048'],
            'tax_rate' => ['required', 'numeric', 'min:0', 'max:100'],
        ]);

        $settings = RestaurantSetting::query()->firstOrNew();
        $settings->fill($validated)->save();

        return back()->with('success', ['message' => 'Restaurant settings updated.']);
    }
}
