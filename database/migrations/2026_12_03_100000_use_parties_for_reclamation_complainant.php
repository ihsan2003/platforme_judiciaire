<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Le réclamant (المشتكي) et la partie adverse (الطرف الآخر) deviennent des lignes de `parties`.
 *
 *  - reclamations.id_partie_reclamant : المشتكي
 *  - reclamations.id_partie_contre    : الطرف الآخر
 *  - reclamations.id_type_reclamant   : نوع المشتكي (propre à chaque réclamation)
 *  - id_demandeur / id_defendeur      : inchangés = rôles dans le dossier (شكايات قضائية)
 *
 * Les réclamants existants sont recopiés dans `parties` (rapprochement par nom, l'institution est
 * reconnue). La table `reclamants` et la colonne `id_reclamant` sont conservées (rendue facultative),
 * mais ne sont plus utilisées par l'application.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reclamations', function (Blueprint $table) {
            $table->foreignId('id_partie_reclamant')->nullable()->after('id_reclamant')->constrained('parties')->nullOnDelete();
            $table->foreignId('id_partie_contre')->nullable()->after('id_partie_reclamant')->constrained('parties')->nullOnDelete();
            $table->foreignId('id_type_reclamant')->nullable()->after('id_partie_contre')->constrained('type_reclamants')->nullOnDelete();
        });

        Schema::table('reclamations', function (Blueprint $table) {
            $table->unsignedBigInteger('id_reclamant')->nullable()->change();
        });

        $this->recopierReclamants();
    }

    private function recopierReclamants(): void
    {
        $institution = DB::table('parties')->where('est_entraide', true)->first(['id', 'nom_partie']);
        $libellesInstitution = array_filter([$institution->nom_partie ?? null, 'التعاون الوطني']);
        $typesMorale = ['شركة', 'مقاولة', 'مرفق عمومي', 'مؤسسة الوسيط', 'مديرية جهوية', 'مديرية إقليمية'];
        $typesNoms = DB::table('type_reclamants')->pluck('type_reclamant', 'id');

        $partieDe = []; // id reclamant => id partie

        foreach (DB::table('reclamants')->orderBy('id')->get() as $r) {
            $nom = trim(preg_replace('/\s+/u', ' ', (string) $r->nom));

            $estInstitution = false;
            foreach ($libellesInstitution as $lib) {
                if ($nom !== '' && str_contains($nom, trim($lib))) {
                    $estInstitution = true;
                    break;
                }
            }

            if ($estInstitution && $institution) {
                $partieDe[$r->id] = $institution->id;
                continue;
            }

            $existante = DB::table('parties')->where('nom_partie', $nom)->where('est_entraide', false)->value('id');

            $partieDe[$r->id] = $existante ?? DB::table('parties')->insertGetId([
                'nom_partie'         => $nom !== '' ? $nom : 'غير معروف',
                'type_personne'      => in_array($typesNoms[$r->id_type_reclamant] ?? null, $typesMorale, true) ? 'اعتباري' : 'ذاتي',
                'identifiant_unique' => null,
                'telephone'          => $r->telephone,
                'email'              => $r->email,
                'adresse'            => $r->adresse,
                'est_entraide'       => false,
                'created_at'         => now(),
                'updated_at'         => now(),
            ]);
        }

        foreach (DB::table('reclamations')->get(['id', 'id_reclamant', 'id_demandeur', 'id_defendeur']) as $rec) {
            $pr = $partieDe[$rec->id_reclamant] ?? null;

            // الطرف الآخر = celle des 2 parties du dossier qui n'est pas le réclamant
            $contre = null;
            if ($pr && $rec->id_demandeur && $rec->id_defendeur) {
                $contre = (int) $rec->id_demandeur === (int) $pr ? $rec->id_defendeur : $rec->id_demandeur;
                if ((int) $contre === (int) $pr) {
                    $contre = null;
                }
            }

            DB::table('reclamations')->where('id', $rec->id)->update([
                'id_partie_reclamant' => $pr,
                'id_partie_contre'    => $contre,
                'id_type_reclamant'   => $rec->id_reclamant
                    ? DB::table('reclamants')->where('id', $rec->id_reclamant)->value('id_type_reclamant')
                    : null,
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('reclamations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('id_partie_reclamant');
            $table->dropConstrainedForeignId('id_partie_contre');
            $table->dropConstrainedForeignId('id_type_reclamant');
        });
    }
};
