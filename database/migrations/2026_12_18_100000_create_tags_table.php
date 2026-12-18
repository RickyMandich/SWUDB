<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tags of the decks: a default list (inserted here, so it exists in production too) plus the custom ones typed by the users
     * Tag dei mazzi: una lista di base (inserita qui, così esiste anche in produzione) più quelli scritti dagli utenti
     */
    public function up(): void
    {
        Schema::create('tags', function (Blueprint $table) {
            $table->id();
            $table->string('name', 30);
            $table->string('slug', 30)->unique(); // nome in minuscolo: "Aggro" e "aggro" sono lo stesso tag
            $table->boolean('is_default')->default(false);
            $table->timestamps();
        });

        Schema::create('deck_tag', function (Blueprint $table) {
            $table->foreignId('deck_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tag_id')->constrained()->cascadeOnDelete();
            $table->primary(['deck_id', 'tag_id']);
        });

        foreach (['Aggro', 'Control', 'Budget', 'Meta'] as $name) {
            DB::table('tags')->insert(['name' => $name, 'slug' => mb_strtolower($name), 'is_default' => true, 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('deck_tag');
        Schema::dropIfExists('tags');
    }
};
