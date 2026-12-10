<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('adverts', function (Blueprint $table) {
            $table->id();
            // RESTRICT: пользователя с объявлениями нельзя удалить «молча» —
            // пропали бы объявления, история модерации и оплаченные услуги.
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            // RESTRICT: по заданию категорию с объявлениями удалить нельзя даже прямым SQL.
            $table->foreignId('category_id')->constrained('categories')->restrictOnDelete();
            $table->string('title');
            $table->text('body');
            $table->decimal('price', 10, 2);
            $table->unsignedInteger('views')->default(0);
            // Значения из App\Enums\AdvertStatus.
            $table->string('status', 20)->default('moderation');
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            // Фильтр «статус + категория» (показывается через EXPLAIN на защите).
            $table->index(['status', 'category_id', 'created_at']);
            // Фильтр только по категории; этот же индекс используется внешним ключом.
            $table->index(['category_id', 'status']);
            // Сортировки списка.
            $table->index('created_at');
            $table->index('price');
            $table->index('views');
            // Топ на главной: published + ORDER BY price DESC.
            $table->index(['status', 'price', 'published_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('adverts');
    }
};
