<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('deck_sideboard_cards', function (Blueprint $table) {
            $table->foreignId('deck_id')->constrained()->cascadeOnDelete();
            $table->string('card_id', 20);
            $table->foreign('card_id')->references('id')->on('cards')->cascadeOnDelete();
            $table->unsignedSmallInteger('quantity');
            $table->timestamps();
            $table->primary(['deck_id', 'card_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('deck_sideboard_cards');
    }
};
