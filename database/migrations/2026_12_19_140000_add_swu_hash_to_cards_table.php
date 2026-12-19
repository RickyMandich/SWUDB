<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Impronta (sha1) dei dati importati di una carta: se alla riscansione è identica, la carta non si tocca.
     * Nullable: le carte già presenti la ricevono al primo scan dopo questa migration.
     */
    public function up(): void
    {
        Schema::table('cards', function (Blueprint $table) {
            $table->string('swu_hash', 40)->nullable()->after('swu_id');
        });
    }

    public function down(): void
    {
        Schema::table('cards', function (Blueprint $table) {
            $table->dropColumn('swu_hash');
        });
    }
};
