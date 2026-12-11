<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Carte che l'utente ha in prestito da altri giocatori (solo il nome di chi le ha prestate): coprono le mancanze finché non si restituiscono
     */
    public function up(): void
    {
        Schema::create('card_loans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('card_id', 20);
            $table->foreign('card_id')->references('id')->on('cards')->cascadeOnDelete();
            $table->string('lender_name', 100);
            $table->unsignedSmallInteger('quantity');
            $table->timestamps();

            $table->unique(['user_id', 'card_id', 'lender_name']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('card_loans');
    }
};
