<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Only the latest version of a deck can be assembled: a flag left on an old version moves to the latest one
     * Solo l'ultima versione di un mazzo può essere assemblata: il segno rimasto su una vecchia passa all'ultima
     */
    public function up(): void
    {
        $decks = DB::table('decks')->where('assembled', true)->get(['id', 'user_id', 'name']);

        foreach ($decks as $deck) {
            $latest = DB::table('decks')->where('user_id', $deck->user_id)->where('name', $deck->name)
                ->orderByDesc('version')->value('id');

            if ($latest !== $deck->id) {
                DB::table('decks')->where('id', $deck->id)->update(['assembled' => false]);
                DB::table('decks')->where('id', $latest)->update(['assembled' => true]);
            }
        }
    }

    /**
     * Data fix only: there is nothing to restore
     * Correzione di soli dati: non c'è nulla da ripristinare
     */
    public function down(): void {}
};
