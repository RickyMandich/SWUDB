<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Identificativo della stampa nella nuova API ufficiale (campo `id` del documento).
     * Nullable: le carte già presenti lo ricevono alla prima scansione, abbinate tramite `cid`.
     */
    public function up(): void
    {
        Schema::table('cards', function (Blueprint $table) {
            $table->string('swu_id', 40)->nullable()->unique()->after('cid');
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
