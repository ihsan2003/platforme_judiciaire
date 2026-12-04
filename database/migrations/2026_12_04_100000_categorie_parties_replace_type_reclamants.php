<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * « type_reclamants » devient « categorie_parties » et se rattache aux PARTIES (parties.id_categorie_partie).
 *
 *  - table type_reclamants → categorie_parties ; colonne type_reclamant → categorie_partie
 *  - parties.id_categorie_partie (facultatif) : reprise depuis les réclamations existantes
 *    (la catégorie du المشتكي de la réclamation la plus récente)
 *  - reclamations.id_type_reclamant : supprimée (la catégorie se lit désormais sur la partie المشتكي)
 *
 * La table `reclamants` (ancienne, conservée) garde sa clé vers la table renommée.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::rename('type_reclamants', 'categorie_parties');
        Schema::table('categorie_parties', function (Blueprint $table) {
            $table->renameColumn('type_reclamant', 'categorie_partie');
        });

        Schema::table('parties', function (Blueprint $table) {
            $table->foreignId('id_categorie_partie')->nullable()->constrained('categorie_parties')->nullOnDelete();
        });

        // Reprise : réclamations les plus anciennes d'abord → la plus récente l'emporte
        DB::table('reclamations')
            ->whereNotNull('id_partie_reclamant')
            ->whereNotNull('id_type_reclamant')
            ->orderBy('date_reception')->orderBy('id')
            ->get(['id_partie_reclamant', 'id_type_reclamant'])
            ->each(fn ($r) => DB::table('parties')
                ->where('id', $r->id_partie_reclamant)
                ->update(['id_categorie_partie' => $r->id_type_reclamant]));

        Schema::table('reclamations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('id_type_reclamant');
        });
    }

    public function down(): void
    {
        Schema::table('reclamations', function (Blueprint $table) {
            $table->foreignId('id_type_reclamant')->nullable()->constrained('categorie_parties')->nullOnDelete();
        });

        DB::statement('UPDATE reclamations r JOIN parties p ON p.id = r.id_partie_reclamant SET r.id_type_reclamant = p.id_categorie_partie');

        Schema::table('parties', function (Blueprint $table) {
            $table->dropConstrainedForeignId('id_categorie_partie');
        });

        Schema::table('categorie_parties', function (Blueprint $table) {
            $table->renameColumn('categorie_partie', 'type_reclamant');
        });
        Schema::rename('categorie_parties', 'type_reclamants');
    }
};
