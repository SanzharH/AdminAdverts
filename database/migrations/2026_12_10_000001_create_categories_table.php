<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            // RESTRICT: нельзя удалить категорию, у которой есть подкатегории.
            $table->foreignId('parent_id')
                ->nullable()
                ->constrained('categories')
                ->restrictOnDelete();
            $table->string('name');
            $table->string('slug')->unique();

            // В MySQL NULL != NULL, поэтому UNIQUE(parent_id, name) не запретил бы
            // две корневые категории с одним названием. Вычисляемая колонка
            // превращает NULL в 0, и составной индекс работает и для корня.
            $table->unsignedBigInteger('parent_key')->storedAs('IFNULL(`parent_id`, 0)');
            $table->unique(['parent_key', 'name']);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('categories');
    }
};
