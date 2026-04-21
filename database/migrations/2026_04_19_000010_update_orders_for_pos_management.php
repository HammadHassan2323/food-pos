<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('id')->constrained()->nullOnDelete();
            $table->foreignId('table_id')->nullable()->after('user_id')->constrained('dining_tables')->nullOnDelete();
            $table->enum('order_type', ['takeaway', 'dine_in'])->default('takeaway')->after('order_number');
            $table->string('customer_name')->nullable()->after('order_type');
            $table->text('notes')->nullable()->after('customer_name');
            $table->decimal('subtotal_amount', 10, 2)->default(0)->after('total_amount');
            $table->decimal('tax_amount', 10, 2)->default(0)->after('subtotal_amount');
            $table->timestamp('paid_at')->nullable()->after('status');
            $table->string('payment_method')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
            $table->dropConstrainedForeignId('table_id');
            $table->dropColumn([
                'order_type',
                'customer_name',
                'notes',
                'subtotal_amount',
                'tax_amount',
                'paid_at',
            ]);
            $table->string('payment_method')->nullable(false)->change();
        });
    }
};
