<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * How many copies of every newly imported card the user wants in the wishlist (0 = none)
     * Quante copie di ogni carta nuova l'utente vuole nella lista desideri (0 = nessuna)
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedTinyInteger('wish_new_cards')->default(0);
            $table->unsignedTinyInteger('wish_new_leaders_bases')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['wish_new_cards', 'wish_new_leaders_bases']);
        });
    }
};
