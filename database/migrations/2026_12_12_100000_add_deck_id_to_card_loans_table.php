<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Loans become per deck: a loan covers the copies of ONE deck only (the proxies stay per user).
     * I prestiti diventano per mazzo: un prestito copre le copie di UN solo mazzo (le proxy restano per utente).
     */
    public function up(): void
    {
        Schema::table('card_loans', function (Blueprint $table) {
            $table->foreignId('deck_id')->nullable()->after('user_id')->constrained()->cascadeOnDelete();
        });

        // Backfill: il mazzo dello stesso utente che contiene la carta (prima gli assemblati, poi quello con l'id più alto).
        // Se non ce n'è nessuno il prestito resta senza mazzo: la riga non si cancella, ma non conta in nessun mazzo.
        DB::table('card_loans')->orderBy('id')->get()->each(function ($loan) {
            $deckId = DB::table('deck_cards')
                ->join('decks', 'decks.id', '=', 'deck_cards.deck_id')
                ->where('decks.user_id', $loan->user_id)
                ->where('deck_cards.card_id', $loan->card_id)
                ->orderByDesc('decks.assembled')
                ->orderByDesc('decks.id')
                ->value('decks.id');

            if ($deckId !== null) {
                DB::table('card_loans')->where('id', $loan->id)->update(['deck_id' => $deckId]);
            }
        });

        // L'ordine conta: il vecchio unique può essere l'indice che sostiene la FK su `user_id`,
        // quindi il nuovo (che comincia con `user_id`) va creato PRIMA di togliere il vecchio.
        Schema::table('card_loans', function (Blueprint $table) {
            $table->unique(['user_id', 'deck_id', 'card_id', 'lender_name']);
        });

        Schema::table('card_loans', function (Blueprint $table) {
            $table->dropUnique(['user_id', 'card_id', 'lender_name']);
        });
    }

    /**
     * Reverse the migrations.
     * Fails if the same person lent the same card to two different decks of the user (the old unique forbids it).
     * Fallisce se la stessa persona ha prestato la stessa carta a due mazzi diversi dell'utente (il vecchio unique lo vieta).
     */
    public function down(): void
    {
        Schema::table('card_loans', function (Blueprint $table) {
            $table->unique(['user_id', 'card_id', 'lender_name']);
        });

        Schema::table('card_loans', function (Blueprint $table) {
            $table->dropUnique(['user_id', 'deck_id', 'card_id', 'lender_name']);
        });

        Schema::table('card_loans', function (Blueprint $table) {
            $table->dropConstrainedForeignId('deck_id');
        });
    }
};
