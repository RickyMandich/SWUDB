<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('decks', function (Blueprint $table) {
            // link da cui il mazzo è stato importato; per i mazzi di questo sito anche il mazzo di origine
            $table->string('source_url', 2048)->nullable();
            $table->foreignId('source_deck_id')->nullable()->constrained('decks')->nullOnDelete();
            $table->timestamp('source_synced_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('decks', function (Blueprint $table) {
            $table->dropConstrainedForeignId('source_deck_id');
            $table->dropColumn(['source_url', 'source_synced_at']);
        });
    }
};
