<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('payment_status', 20)->default('pending')->after('payment_method')->index();
            $table->string('razorpay_order_id')->nullable()->unique()->after('payment_status');
            $table->string('razorpay_payment_id')->nullable()->unique()->after('razorpay_order_id');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropUnique(['razorpay_payment_id']);
            $table->dropUnique(['razorpay_order_id']);
            $table->dropIndex(['payment_status']);
            $table->dropColumn(['payment_status', 'razorpay_order_id', 'razorpay_payment_id']);
        });
    }
};
