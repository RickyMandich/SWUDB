<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Cardmarket expansion id => our set codes that can take its products, in priority order. Cardmarket publishes only
     * the number: these starting values can be changed from the admin page.
     * Id espansione Cardmarket => nostri codici set che possono prenderne i prodotti, in ordine di priorità.
     * Cardmarket pubblica solo il numero: questi valori di partenza si cambiano dalla pagina admin.
     */
    private const EXPANSIONS = [
        5618 => 'SOR', 5638 => 'SOR', 5626 => 'C24,GG,C25,J25,P25,C26', 5688 => 'SOROP,SORWP',
        5769 => 'SHD', 5781 => 'SHD', 5839 => 'SHDOP,SHDWP', 5888 => 'TWI', 5937 => 'TWI', 5939 => 'TWIOP,TWIWP',
        5995 => 'JTL', 6074 => 'JTL', 6075 => 'JTLP,JTLWP', 6023 => 'J24,J25,C24,P25,P26',
        6105 => 'LOF', 6188 => 'LOF', 6206 => 'LOFP,LOFWP', 6418 => 'G25,P25,C25,P26', 6268 => 'IBH', 6101 => 'P25',
        6333 => 'SEC', 6364 => 'SEC', 6386 => 'SECP,SECWP', 6451 => 'LAW', 6452 => 'LAW', 6453 => 'LAWP,LAWWP',
        6472 => 'P26,MV26', 6532 => 'TS26', 6591 => 'ASH', 6642 => 'ASH', 6643 => 'ASHP,ASHWP',
        6759 => 'HMW', 6788 => 'HMW', 6798 => 'HMWP,HMWWP', 6923 => 'IC27', 6972 => 'IC27',
    ];

    public function up(): void
    {
        // prezzo e abbinamento di ogni stampa: a parte da `cards`, così un prezzo non tocca mai la carta
        Schema::create('card_prices', function (Blueprint $table) {
            $table->id();
            $table->string('card_id', 20);
            $table->string('source', 20)->default('cardmarket');
            $table->string('name_en')->nullable();
            $table->unsignedBigInteger('product_id')->nullable()->index();
            $table->string('finish', 6)->nullable();
            $table->string('match_status', 10)->default('unmatched')->index();
            $table->decimal('avg7', 10, 2)->nullable();
            $table->timestamp('priced_at')->nullable();
            $table->timestamps();

            $table->unique(['card_id', 'source']);
            $table->foreign('card_id')->references('id')->on('cards')->cascadeOnDelete()->cascadeOnUpdate();
        });

        Schema::create('cardmarket_products', function (Blueprint $table) {
            $table->unsignedBigInteger('id')->primary();
            $table->unsignedInteger('expansion_id')->index();
            $table->string('name');
            $table->string('name_key')->index();
            $table->string('finishes', 20);
            $table->decimal('avg7', 10, 2)->nullable();
            $table->decimal('avg7_foil', 10, 2)->nullable();
        });

        Schema::create('cardmarket_expansions', function (Blueprint $table) {
            $table->unsignedInteger('id')->primary();
            $table->string('set_codes')->default('');
        });

        foreach (self::EXPANSIONS as $id => $codes) {
            DB::table('cardmarket_expansions')->insert(['id' => $id, 'set_codes' => $codes]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('cardmarket_expansions');
        Schema::dropIfExists('cardmarket_products');
        Schema::dropIfExists('card_prices');
    }
};
