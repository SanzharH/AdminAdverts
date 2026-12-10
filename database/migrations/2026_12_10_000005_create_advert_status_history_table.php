<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('advert_status_history', function (Blueprint $table) {
            $table->id();
            // RESTRICT: журнал модерации — аудит, его нельзя потерять вместе с объявлением.
            $table->foreignId('advert_id')->constrained('adverts')->restrictOnDelete();
            // RESTRICT: в журнале должно оставаться, кто именно менял статус.
            $table->foreignId('moderator_id')->constrained('users')->restrictOnDelete();
            $table->string('from_status', 20);
            $table->string('to_status', 20);
            $table->text('reason')->nullable();
            $table->timestamp('created_at')->useCurrent();

            // История объявления, сначала новые.
            $table->index(['advert_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('advert_status_history');
    }
};
