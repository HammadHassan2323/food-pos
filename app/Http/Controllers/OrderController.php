<?php

namespace App\Http\Controllers;

use App\Models\Deal;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.type' => ['required', Rule::in(['product', 'deal'])],
            'items.*.product_id' => ['nullable', 'integer', 'exists:products,id'],
            'items.*.deal_id' => ['nullable', 'integer', 'exists:deals,id'],
            'items.*.name' => ['required', 'string'],
            'items.*.note' => ['nullable', 'string', 'max:255'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'payment_method' => ['nullable', Rule::in(['cash', 'card'])],
            'status' => ['required', Rule::in(['completed', 'pending'])],
            'order_type' => ['required', Rule::in(['takeaway', 'dine_in'])],
            'table_id' => ['nullable', 'integer', 'exists:dining_tables,id'],
            'customer_name' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
            'priority' => ['nullable', Rule::in(['low', 'normal', 'high'])],
        ]);

        $order = DB::transaction(function () use ($validated) {
            if ($validated['order_type'] === 'dine_in' && ! $validated['table_id']) {
                throw ValidationException::withMessages([
                    'table_id' => 'Please select a table for dine-in orders.',
                ]);
            }

            $taxRate = (float) Setting::getValue('tax_rate', 5);

            $productItems = collect($validated['items'])->where('type', 'product');
            $dealItems = collect($validated['items'])->where('type', 'deal');

            $normalizedProducts = $productItems
                ->groupBy('product_id')
                ->map(fn ($items, $productId) => [
                    'product_id' => (int) $productId,
                    'quantity' => $items->sum('quantity'),
                    'note' => $items->pluck('note')->filter()->join(' | '),
                ])
                ->values();

            $productIds = $normalizedProducts->pluck('product_id')->all();

            $products = Product::query()
                ->whereIn('id', $productIds)
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $deals = Deal::query()
                ->whereIn('id', $dealItems->pluck('deal_id')->filter()->all())
                ->with('items.product:id,name,stock_quantity')
                ->get()
                ->keyBy('id');

            $lineItems = collect();

            $normalizedProducts->each(function (array $item) use ($products, $lineItems) {
                /** @var Product|null $product */
                $product = $products->get($item['product_id']);

                if (! $product) {
                    throw ValidationException::withMessages([
                        'items' => 'One or more selected products are no longer available.',
                    ]);
                }

                if ($product->stock_quantity < $item['quantity']) {
                    throw ValidationException::withMessages([
                        'items' => "Insufficient stock for {$product->name}.",
                    ]);
                }

                $unitPrice = (float) $product->price;
                $subtotal = round($unitPrice * $item['quantity'], 2);

                $product->decrement('stock_quantity', $item['quantity']);

                $lineItems->push([
                    'product_id' => $product->id,
                    'deal_id' => null,
                    'item_type' => 'product',
                    'item_name' => $product->name,
                    'note' => $item['note'] ?: null,
                    'quantity' => $item['quantity'],
                    'unit_price' => $unitPrice,
                    'subtotal' => $subtotal,
                ]);
            });

            $dealItems->each(function (array $item) use ($deals, $lineItems, $products) {
                /** @var Deal|null $deal */
                $deal = $deals->get($item['deal_id']);

                if (! $deal) {
                    throw ValidationException::withMessages([
                        'items' => 'One or more selected deals are no longer available.',
                    ]);
                }

                foreach ($deal->items as $dealItem) {
                    /** @var Product|null $product */
                    $product = $products->get($dealItem->product_id)
                        ?? Product::query()->lockForUpdate()->find($dealItem->product_id);

                    if (! $product || $product->stock_quantity < ($dealItem->quantity * $item['quantity'])) {
                        throw ValidationException::withMessages([
                            'items' => "Insufficient stock for deal {$deal->name}.",
                        ]);
                    }

                    $product->decrement('stock_quantity', $dealItem->quantity * $item['quantity']);
                }

                $unitPrice = (float) $deal->price;
                $subtotal = round($unitPrice * $item['quantity'], 2);

                $lineItems->push([
                    'product_id' => null,
                    'deal_id' => $deal->id,
                    'item_type' => 'deal',
                    'item_name' => $deal->name,
                    'note' => $item['note'] ?? null,
                    'quantity' => $item['quantity'],
                    'unit_price' => $unitPrice,
                    'subtotal' => $subtotal,
                ]);
            });

            $subtotal = $lineItems->sum('subtotal');
            $tax = round($subtotal * ($taxRate / 100), 2);
            $grandTotal = round($subtotal + $tax, 2);

            $dailyToken = ((int) Order::query()
                ->whereDate('created_at', today())
                ->max('daily_token')) + 1;

            $order = Order::create([
                'user_id' => request()->user()?->id,
                'table_id' => $validated['table_id'] ?? null,
                'order_number' => 'ORD-' . now()->format('YmdHis') . '-' . str_pad((string) random_int(1, 9999), 4, '0', STR_PAD_LEFT),
                'daily_token' => $dailyToken,
                'order_type' => $validated['order_type'],
                'customer_name' => $validated['customer_name'] ?? null,
                'notes' => $validated['notes'] ?? null,
                'priority' => $validated['priority'] ?? 'normal',
                'is_served' => false,
                'total_amount' => $grandTotal,
                'subtotal_amount' => $subtotal,
                'tax_amount' => $tax,
                'payment_method' => $validated['payment_method'] ?? null,
                'status' => $validated['status'],
                'paid_at' => $validated['status'] === 'completed' ? now() : null,
            ]);

            $lineItems->each(fn (array $lineItem) => OrderItem::create([
                'order_id' => $order->id,
                ...$lineItem,
            ]));

            return $order->load('table:id,name', 'items.product:id,name', 'items.deal:id,name');
        });

        return to_route('pos.index')->with('success', [
            'message' => 'Order placed successfully.',
            'order' => [
                'id' => $order->id,
                'order_number' => $order->order_number,
                'total_amount' => $order->total_amount,
                'payment_method' => $order->payment_method,
                'status' => $order->status,
                'order_type' => $order->order_type,
                'daily_token' => $order->daily_token,
                'customer_name' => $order->customer_name,
                'created_at' => $order->created_at,
                'subtotal_amount' => $order->subtotal_amount,
                'tax_amount' => $order->tax_amount,
                'table' => $order->table,
                'priority' => $order->priority,
                'is_served' => $order->is_served,
                'items' => $order->items,
            ],
        ]);
    }

    public function update(Request $request, Order $order): RedirectResponse
    {
        $validated = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.type' => ['required', Rule::in(['product', 'deal'])],
            'items.*.product_id' => ['nullable', 'integer', 'exists:products,id'],
            'items.*.deal_id' => ['nullable', 'integer', 'exists:deals,id'],
            'items.*.name' => ['required', 'string'],
            'items.*.note' => ['nullable', 'string', 'max:255'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'payment_method' => ['nullable', Rule::in(['cash', 'card'])],
            'status' => ['required', Rule::in(['completed', 'pending'])],
            'order_type' => ['required', Rule::in(['takeaway', 'dine_in'])],
            'table_id' => ['nullable', 'integer', 'exists:dining_tables,id'],
            'customer_name' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
            'priority' => ['nullable', Rule::in(['low', 'normal', 'high'])],
            'priority' => ['nullable', Rule::in(['low', 'normal', 'high'])],
        ]);

        $order = DB::transaction(function () use ($validated, $order) {
            if ($validated['order_type'] === 'dine_in' && ! $validated['table_id']) {
                throw ValidationException::withMessages([
                    'table_id' => 'Please select a table for dine-in orders.',
                ]);
            }

            foreach ($order->items as $existingItem) {
                if ($existingItem->item_type === 'product' && $existingItem->product_id) {
                    $product = Product::query()
                        ->where('id', $existingItem->product_id)
                        ->lockForUpdate()
                        ->first();
                    if ($product) {
                        $product->increment('stock_quantity', $existingItem->quantity);
                    }
                }

                if ($existingItem->item_type === 'deal' && $existingItem->deal_id) {
                    $deal = Deal::query()->with('items.product:id,stock_quantity')->find($existingItem->deal_id);
                    if ($deal) {
                        foreach ($deal->items as $dealItem) {
                            $product = Product::query()
                                ->where('id', $dealItem->product_id)
                                ->lockForUpdate()
                                ->first();
                            if ($product) {
                                $product->increment('stock_quantity', $dealItem->quantity * $existingItem->quantity);
                            }
                        }
                    }
                }
            }

            $order->items()->delete();

            $taxRate = (float) Setting::getValue('tax_rate', 5);

            $productItems = collect($validated['items'])->where('type', 'product');
            $dealItems = collect($validated['items'])->where('type', 'deal');

            $normalizedProducts = $productItems
                ->groupBy('product_id')
                ->map(fn ($items, $productId) => [
                    'product_id' => (int) $productId,
                    'quantity' => $items->sum('quantity'),
                    'note' => $items->pluck('note')->filter()->join(' | '),
                ])
                ->values();

            $productIds = $normalizedProducts->pluck('product_id')->all();

            $products = Product::query()
                ->whereIn('id', $productIds)
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $deals = Deal::query()
                ->whereIn('id', $dealItems->pluck('deal_id')->filter()->all())
                ->with('items.product:id,name,stock_quantity')
                ->get()
                ->keyBy('id');

            $lineItems = collect();

            $normalizedProducts->each(function (array $item) use ($products, $lineItems) {
                $product = $products->get($item['product_id']);

                if (! $product) {
                    throw ValidationException::withMessages([
                        'items' => 'One or more selected products are no longer available.',
                    ]);
                }

                if ($product->stock_quantity < $item['quantity']) {
                    throw ValidationException::withMessages([
                        'items' => "Insufficient stock for {$product->name}.",
                    ]);
                }

                $unitPrice = (float) $product->price;
                $subtotal = round($unitPrice * $item['quantity'], 2);

                $product->decrement('stock_quantity', $item['quantity']);

                $lineItems->push([
                    'product_id' => $product->id,
                    'deal_id' => null,
                    'item_type' => 'product',
                    'item_name' => $product->name,
                    'note' => $item['note'] ?: null,
                    'quantity' => $item['quantity'],
                    'unit_price' => $unitPrice,
                    'subtotal' => $subtotal,
                ]);
            });

            $dealItems->each(function (array $item) use ($deals, $lineItems, $products) {
                $deal = $deals->get($item['deal_id']);

                if (! $deal) {
                    throw ValidationException::withMessages([
                        'items' => 'One or more selected deals are no longer available.',
                    ]);
                }

                foreach ($deal->items as $dealItem) {
                    $product = $products->get($dealItem->product_id)
                        ?? Product::query()->lockForUpdate()->find($dealItem->product_id);

                    if (! $product || $product->stock_quantity < ($dealItem->quantity * $item['quantity'])) {
                        throw ValidationException::withMessages([
                            'items' => "Insufficient stock for deal {$deal->name}.",
                        ]);
                    }

                    $product->decrement('stock_quantity', $dealItem->quantity * $item['quantity']);
                }

                $unitPrice = (float) $deal->price;
                $subtotal = round($unitPrice * $item['quantity'], 2);

                $lineItems->push([
                    'product_id' => null,
                    'deal_id' => $deal->id,
                    'item_type' => 'deal',
                    'item_name' => $deal->name,
                    'note' => $item['note'] ?? null,
                    'quantity' => $item['quantity'],
                    'unit_price' => $unitPrice,
                    'subtotal' => $subtotal,
                ]);
            });

            $subtotal = $lineItems->sum('subtotal');
            $tax = round($subtotal * ($taxRate / 100), 2);
            $grandTotal = round($subtotal + $tax, 2);

            $order->update([
                'table_id' => $validated['table_id'] ?? null,
                'order_type' => $validated['order_type'],
                'customer_name' => $validated['customer_name'] ?? null,
                'notes' => $validated['notes'] ?? null,
                'priority' => $validated['priority'] ?? $order->priority,
                'total_amount' => $grandTotal,
                'subtotal_amount' => $subtotal,
                'tax_amount' => $tax,
                'payment_method' => $validated['payment_method'] ?? null,
                'status' => $validated['status'],
                'paid_at' => $validated['status'] === 'completed' ? now() : null,
            ]);

            $lineItems->each(fn (array $lineItem) => OrderItem::create([
                'order_id' => $order->id,
                ...$lineItem,
            ]));

            return $order->load('table:id,name', 'items.product:id,name', 'items.deal:id,name');
        });

        return to_route('pos.index')->with('success', [
            'message' => 'Order updated successfully.',
            'order' => [
                'id' => $order->id,
                'order_number' => $order->order_number,
                'total_amount' => $order->total_amount,
                'payment_method' => $order->payment_method,
                'status' => $order->status,
                'order_type' => $order->order_type,
                'priority' => $order->priority,
                'is_served' => $order->is_served,
                'daily_token' => $order->daily_token,
                'customer_name' => $order->customer_name,
                'created_at' => $order->created_at,
                'subtotal_amount' => $order->subtotal_amount,
                'tax_amount' => $order->tax_amount,
                'table' => $order->table,
                'items' => $order->items,
            ],
        ]);
    }

    public function destroy(Order $order): RedirectResponse
    {
        DB::transaction(function () use ($order) {
            foreach ($order->items as $item) {
                if ($item->item_type === 'product' && $item->product_id) {
                    $product = Product::query()
                        ->where('id', $item->product_id)
                        ->lockForUpdate()
                        ->first();
                    if ($product) {
                        $product->increment('stock_quantity', $item->quantity);
                    }
                }

                if ($item->item_type === 'deal' && $item->deal_id) {
                    $deal = Deal::query()->with('items.product:id,stock_quantity')->find($item->deal_id);
                    if ($deal) {
                        foreach ($deal->items as $dealItem) {
                            $product = Product::query()
                                ->where('id', $dealItem->product_id)
                                ->lockForUpdate()
                                ->first();
                            if ($product) {
                                $product->increment('stock_quantity', $dealItem->quantity * $item->quantity);
                            }
                        }
                    }
                }
            }

            $order->items()->delete();
            $order->delete();
        });

        return back()->with('success', ['message' => 'Order deleted successfully.']);
    }

    public function pay(Request $request, Order $order): RedirectResponse
    {
        $validated = $request->validate([
            'payment_method' => ['required', Rule::in(['cash', 'card'])],
        ]);

        if ($order->status === 'completed') {
            return back()->with('success', ['message' => 'Order is already paid.']);
        }

        $order->update([
            'payment_method' => $validated['payment_method'],
            'status' => 'completed',
            'paid_at' => now(),
        ]);

        return back()->with('success', [
            'message' => 'Dine-in bill settled successfully.',
            'order' => $order->fresh()->load('table:id,name', 'items.product:id,name', 'items.deal:id,name'),
        ]);
    }

    public function serve(Order $order): RedirectResponse
    {
        if ($order->order_type !== 'takeaway' || $order->is_served) {
            return back()->with('success', ['message' => 'Order is already served or not eligible.']);
        }

        $order->update(['is_served' => true]);

        return back()->with('success', [
            'message' => 'Takeaway order marked as served.',
            'order' => $order->fresh()->load('table:id,name', 'items.product:id,name', 'items.deal:id,name'),
        ]);
    }

    /**
     * Scan barcode to find order (for table billing)
     */
    public function scan(Request $request, string $code)
    {
        $order = Order::where('order_number', $code)
            ->with(['table:id,name', 'items.product:id,name', 'items.deal:id,name'])
            ->firstOrFail();

        if ($order->status === 'completed') {
            return response()->json(['error' => 'Order already paid'], 400);
        }

        return response()->json([
            'order' => [
                'id' => $order->id,
                'order_number' => $order->order_number,
                'total_amount' => $order->total_amount,
                'payment_method' => $order->payment_method,
                'status' => $order->status,
                'order_type' => $order->order_type,
                'daily_token' => $order->daily_token,
                'customer_name' => $order->customer_name,
                'created_at' => $order->created_at,
                'subtotal_amount' => $order->subtotal_amount,
                'tax_amount' => $order->tax_amount,
                'table' => $order->table,
                'priority' => $order->priority,
                'is_served' => $order->is_served,
                'items' => $order->items,
            ]
        ]);
    }
}

