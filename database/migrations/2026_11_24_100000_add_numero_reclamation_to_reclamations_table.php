<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reclamations', function (Blueprint $table) {
            // شكاية عدد
            $table->string('numero_reclamation', 50)->nullable()->after('objet');
            $table->index('numero_reclamation');
        });
    }

    public function down(): void
    {
        Schema::table('reclamations', function (Blueprint $table) {
            $table->dropIndex(['numero_reclamation']);
            $table->dropColumn('numero_reclamation');
        });
    }
};
