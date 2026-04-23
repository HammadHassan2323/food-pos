<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Deal;
use App\Models\DiningTable;
use App\Models\Product;
use App\Models\RestaurantSetting;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class PosSeeder extends Seeder
{
    public function run(): void
    {
        $menu = [
            'Pizza' => [
                ['name' => 'Margherita Pizza', 'price' => 12.99, 'stock' => 30],
                ['name' => 'Pepperoni Pizza', 'price' => 14.49, 'stock' => 25],
                ['name' => 'Chicken Supreme Pizza', 'price' => 15.99, 'stock' => 20],
            ],
            'Burgers' => [
                ['name' => 'Classic Beef Burger', 'price' => 8.99, 'stock' => 40],
                ['name' => 'Double Cheese Burger', 'price' => 10.49, 'stock' => 34],
                ['name' => 'Zinger Burger', 'price' => 9.79, 'stock' => 38],
            ],
            'Shawarma' => [
                ['name' => 'Chicken Shawarma', 'price' => 7.25, 'stock' => 50],
                ['name' => 'Spicy Shawarma Wrap', 'price' => 7.95, 'stock' => 44],
                ['name' => 'Special Platter Shawarma', 'price' => 11.50, 'stock' => 25],
            ],
            'Fries' => [
                ['name' => 'Loaded Fries', 'price' => 5.50, 'stock' => 60],
                ['name' => 'Masala Fries', 'price' => 4.75, 'stock' => 55],
                ['name' => 'Cheese Fries', 'price' => 5.95, 'stock' => 48],
            ],
            'Drinks' => [
                ['name' => 'Fresh Lime Soda', 'price' => 2.99, 'stock' => 80],
                ['name' => 'Cold Coffee', 'price' => 3.99, 'stock' => 35],
                ['name' => 'Soft Drink Regular', 'price' => 1.99, 'stock' => 100],
            ],
        ];

$images = [
            'Pizza' => 'https://images.unsplash.com/photo-1574071318509-1bc6f5997374?auto=format&fit=crop&w=800&q=80',
            'Burgers' => 'https://images.unsplash.com/photo-1568901346375-23c9450c58cd?auto=format&fit=crop&w=800&q=80',
            'Shawarma' => 'https://images.unsplash.com/photo-1529006557810-274b9b2fc783?auto=format&fit=crop&w=800&q=80',
            'Fries' => 'https://images.unsplash.com/photo-1573080496219-bb080dd4f877?auto=format&fit=crop&w=800&q=80',
            'Drinks' => 'https://images.unsplash.com/photo-1544145945-f90425340c7e?auto=format&fit=crop&w=800&q=80',
        ];

        foreach ($menu as $categoryName => $products) {
            $category = Category::query()->updateOrCreate(
                ['slug' => Str::slug($categoryName)],
                [
                    'name' => $categoryName,
                    'icon' => Str::lower($categoryName),
                ]
            );

            foreach ($products as $product) {
                Product::query()->updateOrCreate(
                    ['name' => $product['name']],
                    [
                        'category_id' => $category->id,
                        'description' => "Fresh {$product['name']} prepared for quick service.",
                        'price' => $product['price'],
                        'image_path' => $images[$categoryName],
                        'stock_quantity' => $product['stock'],
                    ]
                );
            }
        }

        $familyDeal = Deal::query()->updateOrCreate(
            ['name' => 'Family Combo'],
            [
                'description' => '2 burgers, 2 drinks, and 1 fries basket.',
                'price' => 19.99,
                'is_active' => true,
            ]
        );

        $familyDeal->items()->delete();
        $familyDeal->items()->createMany([
            ['product_id' => Product::query()->where('name', 'Classic Beef Burger')->value('id'), 'quantity' => 2],
            ['product_id' => Product::query()->where('name', 'Soft Drink Regular')->value('id'), 'quantity' => 2],
            ['product_id' => Product::query()->where('name', 'Loaded Fries')->value('id'), 'quantity' => 1],
        ]);

        foreach (range(1, 10) as $number) {
            DiningTable::query()->updateOrCreate(
                ['name' => 'Table ' . $number],
                ['seats' => $number <= 4 ? 4 : 6, 'is_active' => true]
            );
        }

        RestaurantSetting::query()->updateOrCreate(
            ['id' => 1],
            [
                'shop_name' => 'Orange Bite Fast Food',
                'phone_number' => '+92 300 1234567',
                'address' => 'Main Food Street, Karachi',
                'logo_path' => 'https://placehold.co/160x160/f97316/ffffff?text=OB',
                'tax_rate' => 5,
            ]
        );

        Setting::putMany([
            'site_name' => 'Orange Bite Fast Food',
            'address' => 'Main Food Street, Karachi',
            'phone_primary' => '+92 300 1234567',
            'phone_secondary' => '+92 321 7654321',
            'receipt_footer_message' => 'Complaints? Please contact us on the numbers above.',
            'logo_path' => 'https://placehold.co/160x160/f97316/ffffff?text=OB',
            'tax_rate' => '5',
        ]);

        User::query()->updateOrCreate(
            ['email' => 'admin@pos.local'],
            [
                'name' => 'Owner Admin',
                'role' => 'admin',
                'password' => Hash::make('Admin@12345'),
            ]
        );
    }
}
