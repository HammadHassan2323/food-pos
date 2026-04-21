<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->foreignId('deal_id')->nullable()->after('product_id')->constrained()->nullOnDelete();
            $table->string('item_type')->default('product')->after('deal_id');
            $table->string('item_name')->nullable()->after('item_type');
            $table->foreignId('product_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('deal_id');
            $table->dropColumn(['item_type', 'item_name']);
            $table->foreignId('product_id')->nullable(false)->change();
        });
    }
};
