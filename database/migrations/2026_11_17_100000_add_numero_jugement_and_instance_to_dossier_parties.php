<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // رقم الحكم
        Schema::table('jugements', function (Blueprint $table) {
            $table->string('numero_jugement', 50)->nullable()->after('id_type_jugement');
            $table->index('numero_jugement');
        });

        // Le rôle d'une partie (المدعي / المدعى عليه) peut changer d'une instance à l'autre
        // (1re instance → appel). id_dossier_tribunal = instance concernée ;
        // NULL = rôle valable pour toutes les instances du dossier (lignes historiques).
        Schema::table('dossier_parties', function (Blueprint $table) {
            $table->foreignId('id_dossier_tribunal')
                  ->nullable()
                  ->after('id_dossier')
                  ->constrained('dossier_tribunaux')
                  ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('dossier_parties', function (Blueprint $table) {
            $table->dropConstrainedForeignId('id_dossier_tribunal');
        });

        Schema::table('jugements', function (Blueprint $table) {
            $table->dropIndex(['numero_jugement']);
            $table->dropColumn('numero_jugement');
        });
    }
};
