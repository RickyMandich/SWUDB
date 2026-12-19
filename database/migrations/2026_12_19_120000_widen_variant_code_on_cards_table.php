<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * La nuova API dà il codice variante come slug ("hyperspace-foil", "serialized-prestige-rose-gold"...),
     * troppo lungo per le 10 lettere dei vecchi codici numerici ("02", "03"...).
     */
    public function up(): void
    {
        Schema::table('cards', function (Blueprint $table) {
            $table->string('variant_code', 50)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('cards', function (Blueprint $table) {
            $table->string('variant_code', 10)->nullable()->change();
        });
    }
};
