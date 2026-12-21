<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Date du dernier changement de mot de passe : sert au renouvellement obligatoire (6 mois)
            $table->timestamp('password_changed_at')->nullable()->after('must_change_password');
        });

        // Comptes existants : les 6 mois courent à partir d'aujourd'hui (pas d'expiration immédiate)
        DB::table('users')->update(['password_changed_at' => now()]);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('password_changed_at');
        });
    }
};
