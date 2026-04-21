<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Deal;
use App\Models\DiningTable;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use Inertia\Inertia;
use Inertia\Response;

class AdminController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Index', [
            'categories' => Category::query()->orderBy('name')->get(),
            'products' => Product::query()->with('category:id,name')->orderBy('name')->get(),
            'deals' => Deal::query()->with('items.product:id,name')->orderBy('name')->get(),
            'tables' => DiningTable::query()->orderBy('name')->get(),
            'users' => User::query()->orderBy('name')->get(['id', 'name', 'email', 'role']),
            'settings' => Setting::pairs([
                'site_name',
                'address',
                'phone_primary',
                'phone_secondary',
                'receipt_footer_message',
                'logo_path',
                'tax_rate',
            ]),
        ]);
    }
}
