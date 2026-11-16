<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('dossier_judiciaires', function (Blueprint $table) {
            // ملاحظات (colonne « observations » du fichier d'import)
            $table->text('observations')->nullable()->after('action_service');
        });
    }

    public function down(): void
    {
        Schema::table('dossier_judiciaires', function (Blueprint $table) {
            $table->dropColumn('observations');
        });
    }
};
