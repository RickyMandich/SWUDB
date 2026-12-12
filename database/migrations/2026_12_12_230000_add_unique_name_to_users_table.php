<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * The user name is part of the deck URLs (`/mazzo/{username}/...`), so it must be unique. It fails if duplicates already exist: rename them first.
     * Il nome utente fa parte degli indirizzi dei mazzi (`/mazzo/{username}/...`), quindi deve essere unico. Fallisce se ci sono già doppioni: vanno prima rinominati.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unique('name');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['name']);
        });
    }
};
