<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('advert_photos', function (Blueprint $table) {
            $table->id();
            // CASCADE: фото не имеет смысла без объявления.
            $table->foreignId('advert_id')->constrained('adverts')->cascadeOnDelete();
            $table->string('path');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            // Выборка «первое фото по порядку» и плитка на странице объявления.
            $table->index(['advert_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('advert_photos');
    }
};
