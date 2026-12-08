<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('admin_notifications', function (Blueprint $table) {
            $table->id();
            $table->string('type'); // order_placed, order_cancelled, payment, review, order_shipped, order_delivered, low_stock
            $table->string('title');
            $table->text('message');
            $table->string('link')->nullable(); // /admin/orders/12
            $table->boolean('is_read')->default(false);
            $table->timestamps();
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('admin_notifications');
    }
};