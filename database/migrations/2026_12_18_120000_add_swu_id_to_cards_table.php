<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Adds cards.swu_id: the id of the printing in the new official API (back.starwarsunlimited.com).
     * It lets the importer recognise a card even when the API gives no legacyUid (prints released after the old API closed).
     * No backfill: existing cards get it at their first scan.
     *
     * Aggiunge cards.swu_id: l'id della stampa nella nuova API ufficiale (back.starwarsunlimited.com).
     * Serve all'importer per riconoscere una carta anche quando l'API non dà il legacyUid (stampe uscite dopo la chiusura della vecchia API).
     * Nessun backfill: le carte esistenti lo ricevono al primo scan.
     */
    public function up(): void
    {
        Schema::table('cards', function (Blueprint $table) {
            $table->string('swu_id', 40)->nullable()->unique()->after('cid')
                ->comment('Id della stampa nella nuova API ufficiale. NULL finché la carta non viene riscansionata.');
        });
    }

    public function down(): void
    {
        Schema::table('cards', function (Blueprint $table) {
            $table->dropUnique(['swu_id']);
            $table->dropColumn('swu_id');
        });
    }
};
