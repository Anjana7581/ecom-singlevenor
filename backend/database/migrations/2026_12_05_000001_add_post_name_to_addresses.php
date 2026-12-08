<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('user_addresses', function (Blueprint $table) {
            if (!Schema::hasColumn('user_addresses', 'post_name')) {
                $table->string('post_name', 100)->nullable()->after('address');
            }
        });
        Schema::table('orders', function (Blueprint $table) {
            if (!Schema::hasColumn('orders', 'post_name')) {
                $table->string('post_name', 100)->nullable()->after('address');
            }
        });
    }
    public function down(): void
    {
        Schema::table('user_addresses', function (Blueprint $table) {
            $table->dropColumn('post_name');
        });
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('post_name');
        });
    }
};