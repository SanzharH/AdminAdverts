<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('advert_services', function (Blueprint $table) {
            $table->id();
            // RESTRICT: это финансовые записи (выручка), их нельзя терять при удалении объявления.
            $table->foreignId('advert_id')->constrained('adverts')->restrictOnDelete();
            // Значения из App\Enums\ServiceType.
            $table->string('type', 20);
            $table->timestamp('starts_at');
            $table->timestamp('ends_at');
            // Цена копируется из тарифа в момент подключения.
            $table->decimal('price', 10, 2);
            // RESTRICT: кто подключил платную услугу — обязательная информация.
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            // Ручное отключение: запись не удаляется, а помечается.
            $table->timestamp('cancelled_at')->nullable();
            // SET NULL: сам факт отключения хранится в cancelled_at,
            // автор — дополнительная информация и может быть потерян.
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            // created_at = дата подключения (по ней считается выручка за месяц).
            $table->timestamps();

            // Продление: поиск последней активной/запланированной услуги того же типа.
            $table->index(['advert_id', 'type', 'ends_at']);
            // scope active(): starts_at <= now < ends_at AND cancelled_at IS NULL.
            $table->index(['type', 'cancelled_at', 'ends_at', 'starts_at']);
            // Выручка за месяц по дате подключения.
            $table->index(['type', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('advert_services');
    }
};
