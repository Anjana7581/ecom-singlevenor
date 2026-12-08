<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $t) {
            $t->id();
            $t->string('order_number')->unique();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('name');
            $t->string('phone', 20);
            $t->string('email')->nullable();
            $t->string('address', 500);
            $t->string('city', 100);
            $t->string('state', 100);
            $t->string('pincode', 10);
            $t->text('notes')->nullable();
            $t->decimal('subtotal', 10, 2);
            $t->decimal('shipping', 10, 2)->default(0);
            $t->decimal('total', 10, 2);
            $t->string('payment_method', 20)->default('cod');
            $t->string('status', 20)->default('pending')->index();
            $t->timestamps();
        });

        Schema::create('order_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $t->string('name');
            $t->string('sku', 100)->nullable();
            $t->string('color', 40)->nullable();
            $t->string('unit', 20)->nullable();
            $t->decimal('price', 10, 2);
            $t->unsignedInteger('qty');
            $t->decimal('line_total', 10, 2);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
    }
};