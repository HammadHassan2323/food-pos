<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Deal;
use App\Models\DiningTable;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller
{
    public function index(): Response
    {
        $categories = Category::query()
            ->select(['id', 'name', 'slug', 'icon'])
            ->with([
                'products' => fn ($query) => $query
                    ->select([
                        'id',
                        'category_id',
                        'name',
                        'description',
                        'price',
                        'image_path',
                        'stock_quantity',
                    ])
                    ->orderBy('name'),
            ])
            ->orderBy('name')
            ->get();

        $products = Product::query()
            ->select([
                'id',
                'category_id',
                'name',
                'description',
                'price',
                'image_path',
                'stock_quantity',
            ])
            ->with('category:id,name,slug')
            ->orderBy('name')
            ->get();

        $deals = Deal::query()
            ->where('is_active', true)
            ->with('items.product:id,name')
            ->orderBy('name')
            ->get();

        $tables = DiningTable::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $activeOrders = Order::query()
            ->where('order_type', 'dine_in')
            ->where('status', 'pending')
            ->with(['table:id,name,seats', 'items.product:id,name', 'items.deal:id,name'])
            ->latest()
            ->get();

        $recentOrders = Order::query()
            ->whereDate('created_at', today())
            ->with(['table:id,name', 'items.product:id,name', 'items.deal:id,name'])
            ->latest()
            ->get()
            ->sortByDesc(fn ($order) => match ($order->priority) {
                'high' => 3,
                'normal' => 2,
                'low' => 1,
                default => 2,
            })
            ->values()
            ->take(6);

        $todayOrdersCount = Order::query()
            ->whereDate('created_at', today())
            ->count();

        return Inertia::render('POS/Index', [
            'categories' => $categories,
            'products' => $products,
            'deals' => $deals,
            'tables' => $tables,
            'activeOrders' => $activeOrders,
            'recentOrders' => $recentOrders,
            'todayOrdersCount' => $todayOrdersCount,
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

    public function recentOrders(): Response
    {
        $recentOrders = Order::query()
            ->whereDate('created_at', today())
            ->with(['table:id,name', 'items.product:id,name', 'items.deal:id,name'])
            ->latest()
            ->get()
            ->sortByDesc(fn ($order) => match ($order->priority) {
                'high' => 3,
                'normal' => 2,
                'low' => 1,
                default => 2,
            })
            ->values()
            ->take(12);

        return Inertia::render('Orders/Recent', [
            'recentOrders' => $recentOrders,
            'settings' => Setting::pairs([
                'site_name',
                'logo_path',
                'tax_rate',
            ]),
        ]);
    }
}
