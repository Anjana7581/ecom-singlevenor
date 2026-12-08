<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $t) {
            $t->string('unit', 20)->default('pcs')->after('stock');
            $t->string('warranty', 100)->nullable()->after('unit');
            $t->string('badge', 30)->nullable()->after('warranty');
            $t->json('colors')->nullable()->after('badge');
            $t->json('specifications')->nullable()->after('colors');
            $t->json('gallery')->nullable()->after('specifications');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $t) {
            $t->dropColumn(['unit', 'warranty', 'badge', 'colors', 'specifications', 'gallery']);
        });
    }
};