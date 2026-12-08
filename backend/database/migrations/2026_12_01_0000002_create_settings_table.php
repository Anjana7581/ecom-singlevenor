<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('site_name')->default('Your Store');
            $table->string('logo')->nullable();
            $table->string('tagline')->nullable();
            $table->string('address')->nullable();
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->string('whatsapp')->nullable();
            $table->string('map_embed')->nullable();
            $table->string('instagram')->nullable();
            $table->string('facebook')->nullable();
            $table->string('youtube')->nullable();
            $table->string('x_link')->nullable();
            $table->string('location')->nullable();
            $table->string('shop_hours')->nullable();
            $table->text('footer_about')->nullable();
            $table->string('footer_copyright')->nullable();
            $table->longText('about_page')->nullable();
            $table->longText('privacy_page')->nullable();
            $table->longText('terms_page')->nullable();
            $table->longText('shipping_page')->nullable();
            $table->longText('returns_page')->nullable();
            $table->longText('contact_page')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};