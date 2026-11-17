<?php

namespace App\Console\Commands;

use App\Console\Commands\Concerns\ImporteDepuisExcel;
use App\Models\Audience;
use App\Models\Chambre;
use App\Models\DegreeJuridiction;
use App\Models\DossierJudiciaire;
use App\Models\DossierTribunal;
use App\Models\Finance;
use App\Models\Juge;
use App\Models\Jugement;
use App\Models\Partie;
use App\Models\PositionInstitution;
use App\Models\StatutDossier;
use App\Models\TypeAudience;
use App\Models\TypeJugement;
use App\Models\TypePartie;
use App\Support\NumeroDossier;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Import des dossiers depuis un fichier Excel (.xlsx) ou CSV/TSV.
 *
 * Colonnes attendues (en-têtes) :
 *   observations | مع /ضد | الحكم | موضوع النزاع | نوعية الملف
 *   | الإجراء المتخذ من طرف مصلحة المنازعات والشؤون القانونية
 *   | المدعى عليه | المدعي | ملف عدد | السنة | nom_tribunal_corrigé | الغرفة
 *   | nom_province_corrigé | nom_commune | id | numero_jugement | date_jugement
 *   | type_jugement | montant | date_audience_hokm | date_prochaine_audience
 *
 * Regroupement : les lignes qui portent le même « id » forment UN seul dossier
 * (chaque ligne = une instance tribunal + numéro, avec son jugement éventuel).
 *
 * Correspondances :
 *   observations          → dossier_judiciaires.observations
 *   مع /ضد                → position de l'institution dans le jugement
 *   type_jugement         → ختامي (défaut) | تمهيدي (sans parties ni montant)
 *   montant               → montant condamné (partie adverse si « مع », institution si « ضد ») + finance
 *   date_jugement         → date du jugement (sinon date lue dans « الحكم »)
 *   date_audience_hokm    → audience de type « الحكم » (créée à la date du jugement)
 *   date_prochaine_audience → prochaine audience (une audience planifiée est créée
 *                           si la ligne n'a pas de jugement)
 *   numero_jugement       → jugements.numero_jugement (رقم الحكم)
 *   parties               → rôle (demandeur / défendeur) enregistré PAR INSTANCE : un
 *                           dossier dont les rôles s'inversent en appel est donc correct
 *
 * Idempotent : une instance (tribunal + numéro) déjà présente est ignorée, sauf si la
 * ligne apporte un jugement / une audience encore absent(e).
 *
 * Les avertissements (إنذار) et les réclamations (شكاية) ont chacun leur propre
 * commande et leur propre fichier : import:avertissements et import:reclamations.
 * Si de telles lignes se trouvent dans ce fichier, elles sont ignorées (et signalées).
 *
 *   php artisan import:dossiers fichier.xlsx --dry-run
 *   php artisan import:dossiers fichier.xlsx --institution="التعاون الوطني"
 */
class ImportDossiersExcel extends Command
{
    use ImporteDepuisExcel;

    /** id (colonne « id » du fichier) => id du dossier créé pendant cette exécution. */
    private array $dossiersParId = [];
    private $positions;
    private $typesAudience;

    protected $signature = 'import:dossiers
        {fichier : Chemin du fichier .xlsx / .csv / .tsv}
        {--feuille= : Nom de la feuille (défaut : la première)}
        {--dry-run : Simule l\'import (tout est annulé à la fin)}
        {--user= : E-mail de l\'utilisateur « créateur » (défaut : premier utilisateur)}
        {--institution=* : Fragment de nom identifiant la partie institution (est_entraide), ex. "التعاون الوطني"}
        {--creer-types : Crée les types d\'affaire inconnus au lieu de rejeter la ligne}';

    protected $description = 'Importe les dossiers judiciaires depuis un fichier Excel/CSV (avertissements et réclamations : voir import:avertissements / import:reclamations)';

    public function handle(): int
    {
        $this->positions = PositionInstitution::all();
        $this->typesAudience = TypeAudience::all();

        return $this->importerFichier(
            colonnesRequises: ['ملف عدد', 'السنة', 'نوعية الملف'],
            nature: fn (array $row) => $this->natureLigne($row['ملف عدد'] ?? ''),
            traiter: fn (string $nature, array $row) => match ($nature) {
                'avertissement' => ['ignore', 'Avertissement (إنذار) : à importer avec « php artisan import:avertissements »'],
                'reclamation'   => ['ignore', 'Réclamation (شكاية) : à importer avec « php artisan import:reclamations »'],
                default         => $this->traiterDossier($row),
            },
            libelles: [
                'dossier'       => 'Dossiers',
                'avertissement' => 'Avertissements (إنذار) — hors périmètre',
                'reclamation'   => 'Réclamations (شكاية) — hors périmètre',
                'vide'          => 'Sans numéro',
            ],
            prefixeRapport: 'rapport_import_dossiers',
            cleNumero: 'ملف عدد',
        );
    }

    /** dossier | avertissement | reclamation | vide, d'après la colonne « ملف عدد ». */
    private function natureLigne(string $numero): string
    {
        $cle = $this->cle($numero);
        if ($cle === '') {
            return 'vide';
        }
        if (str_contains($cle, 'انذار')) {
            return 'avertissement';
        }
        if (str_contains($cle, 'شكاي')) {
            return 'reclamation';
        }
        return 'dossier';
    }

    /** @return array{0:string,1:string} [statut, message] */
    private function traiterDossier(array $row): array
    {
        $messages = [];

        // ── Année / dates ──────────────────────────────────────────
        $dateOuverture = $this->dateDeLigne($row);

        // ── Numéro de dossier ──────────────────────────────────────
        [$numero, $noteNumero] = $this->numeroCanonique($row['ملف عدد'] ?? '');
        $noteNumero && $messages[] = $noteNumero;

        // ── Tribunal ───────────────────────────────────────────────
        [$tribunal, $noteTribunal] = $this->trouverTribunal($row);
        $noteTribunal && $messages[] = $noteTribunal;

        // ── Données de jugement / audience de la ligne ─────────────
        $idFichier = $this->vide($row['id'] ?? '');
        $texteHukm = $this->vide($row['الحكم'] ?? '');
        $numJugement = $this->vide($row['numero_jugement'] ?? '');
        $dateJugement = $this->dateCellule($row['date_jugement'] ?? '', 'date_jugement', $messages);
        $dateAudienceHokm = $this->dateCellule($row['date_audience_hokm'] ?? '', 'date_audience_hokm', $messages);
        $dateProchaine = $this->dateCellule($row['date_prochaine_audience'] ?? '', 'date_prochaine_audience', $messages);

        $aJugement = $texteHukm || $dateJugement || $numJugement;
        if ($aJugement) {
            if (! $dateJugement) {
                $dateJugement = ($texteHukm ? $this->dateDansTexte($texteHukm) : null) ?? $dateAudienceHokm;
            }
            if (! $dateJugement) {
                $dateJugement = $dateOuverture->copy();
                $messages[] = "Date du jugement introuvable : date d'ouverture utilisée";
            }
            $texteHukm ??= 'حكم عدد ' . ($numJugement ?? '') . ' بتاريخ ' . $dateJugement->format('d/m/Y');
        }

        // ── Idempotence : l'instance existe-t-elle déjà ? ──────────
        $instance = DossierTribunal::where('id_tribunal', $tribunal->id)
            ->where('numero_dossier_tribunal', $numero)->first();

        if ($instance) {
            $dossier = $instance->dossier;
            $idFichier && $this->dossiersParId[$idFichier] = $dossier->id;

            $dejaJugement = $aJugement
                && $instance->jugements()->whereDate('date_jugement', $dateJugement->toDateString())->exists();
            $dejaAudience = ! $aJugement && $dateProchaine
                && $instance->audiences()->whereDate('date_audience', $dateProchaine->toDateString())->exists();

            if ((! $aJugement && ! $dateProchaine) || $dejaJugement || $dejaAudience) {
                return ['ignore', 'Déjà importé (même tribunal et même numéro)'];
            }
            $messages[] = "Instance existante #{$instance->id} : jugement / audience ajouté(e)";
        } else {
            // ── Type d'affaire, commune, chambre ───────────────────
            $type = $this->trouverTypeAffaire($row['نوعية الملف'] ?? '');

            $commune = $this->trouverCommune($row, $tribunal);
            if (! $commune && ($row['nom_commune'] ?? '') !== '') {
                $messages[] = "Commune introuvable : « {$row['nom_commune']} » (laissée vide)";
            }

            $chambre = null;
            if ($nomChambre = $this->vide($row['الغرفة'] ?? '')) {
                $cleChambre = $this->cle($nomChambre);
                $chambre = Chambre::where('id_tribunal', $tribunal->id)->get()
                    ->first(fn ($c) => $this->cle($c->chambre) === $cleChambre);
                $chambre || $messages[] = "Chambre introuvable : « {$nomChambre} » (laissée vide)";
            }
        }

        // ── Parties ────────────────────────────────────────────────
        [$demandeur, $defendeur] = $this->partiesDeLigne($row);
        $typeDemandeur = TypePartie::where('type_partie', 'المدعي')->value('id')
            ?? throw new RuntimeException('Type de partie introuvable : المدعي');
        $typeDefendeur = TypePartie::where('type_partie', 'المدعى عليه')->value('id')
            ?? throw new RuntimeException('Type de partie introuvable : المدعى عليه');

        $objet = $this->vide($row['موضوع النزاع'] ?? '');
        $action = $this->vide($row['الإجراء المتخذ من طرف مصلحة المنازعات والشؤون القانونية'] ?? '');
        $observations = $this->vide($row['observations'] ?? '');

        // ── Dossier : les lignes de même « id » forment un seul dossier ──
        if (! $instance) {
            $dossier = ($idFichier && isset($this->dossiersParId[$idFichier]))
                ? DossierJudiciaire::find($this->dossiersParId[$idFichier])
                : null;

            if ($dossier) {
                $messages[] = "Rattaché au dossier #{$dossier->id} (même id « {$idFichier} »)";
            } else {
                $dossier = DossierJudiciaire::create([
                    'objet_litige'    => $objet,
                    'action_service'  => $action,
                    'observations'    => $observations,
                    'id_type_affaire' => $type->id,
                    'date_ouverture'  => $dateOuverture,
                    'created_by'      => $this->createur->id,
                ]);
                $idFichier && $this->dossiersParId[$idFichier] = $dossier->id;
            }
        }

        // Compléter / ajuster le dossier (ligne rattachée ou instance existante)
        $maj = [];
        if (! $dossier->objet_litige && $objet) {
            $maj['objet_litige'] = $objet;
        }
        if (! $dossier->action_service && $action) {
            $maj['action_service'] = $action;
        }
        if (! $dossier->observations && $observations) {
            $maj['observations'] = $observations;
        }
        if ($dossier->date_ouverture && $dateOuverture->lt($dossier->date_ouverture)) {
            $maj['date_ouverture'] = $dateOuverture;
        }
        $maj && $dossier->update($maj);

        // ── Instance tribunal ──────────────────────────────────────
        if (! $instance) {
            $degre = $tribunal->id_degre
                ? DegreeJuridiction::find($tribunal->id_degre)
                : DegreeJuridiction::premierDegre();

            $instance = DossierTribunal::create([
                'id_dossier'              => $dossier->id,
                'id_tribunal'             => $tribunal->id,
                'id_degre'                => $degre?->id ?? throw new RuntimeException('Aucun degré de juridiction en base'),
                'id_commune'              => $commune?->id,
                'id_chambre'              => $chambre?->id,
                'numero_dossier_tribunal' => $numero,
                'date_debut'              => $dateOuverture,
            ]);
        }

        // ── Rôles des parties pour CETTE instance ──────────────────
        foreach ([[$demandeur, $typeDemandeur], [$defendeur, $typeDefendeur]] as [$partie, $idType]) {
            $partie && $this->lierPartie($dossier, $instance, $partie, $idType, $dateOuverture);
        }

        // ── Jugement + audiences ───────────────────────────────────
        $juge = Juge::firstOrCreate(
            ['id_tribunal' => $tribunal->id, 'nom_complet' => 'غير محدد'],
            ['grade' => null, 'specialisation' => null]
        );

        if ($aJugement) {
            $labelType = $this->vide($row['type_jugement'] ?? '') ?? '';
            $preparatoire = str_contains($this->cle($labelType), 'تمهيد');
            $typeJugement = TypeJugement::where('type_jugement', $preparatoire ? TypeJugement::PREPARATOIRE : TypeJugement::AU_FOND)->first();
            if ($labelType !== '' && ! $preparatoire && ! str_contains($this->cle($labelType), 'ختام')) {
                $messages[] = "Type de jugement inconnu : « {$labelType} » (حكم ختامي utilisé)";
            }

            // Audience à la date du jugement (exigée par les règles de gestion de l'application)
            $dateAudience = $dateAudienceHokm ?? $dateJugement;
            if ($dateAudienceHokm && ! $dateAudienceHokm->isSameDay($dateJugement)) {
                $messages[] = "date_audience_hokm ({$dateAudienceHokm->toDateString()}) ≠ date_jugement ({$dateJugement->toDateString()})";
            }
            $this->creerAudience(
                $instance, $juge, $preparatoire ? 'آخر' : 'الحكم', $dateAudience, $dateProchaine
            );

            $jugement = Jugement::create([
                'id_dossier_tribunal' => $instance->id,
                'id_juge'             => $juge->id,
                'id_type_jugement'    => $typeJugement?->id,
                'numero_jugement'     => $numJugement,
                'date_jugement'       => $dateJugement,
                'contenu_dispositif'  => $texteHukm,
                'est_definitif'       => false,
                'created_by'          => $this->createur->id,
            ]);
            // JugementObserver → recalculerStatut() : « تم الحكم »

            if (! $preparatoire) {
                $messages = array_merge($messages, $this->enregistrerPartiesEtMontant(
                    $jugement, $row, $demandeur, $defendeur
                ));

                // « حفظ » (classement) — sans confondre avec « حفظ البت في الصائر » (réserve des dépens)
                if (preg_match('/(?:ال)?حفظ(?!\s+(?:ال)?(?:بت|بث|صائر))/u', $texteHukm)) {
                    $statut = StatutDossier::where('statut_dossier', 'حفظ')->first();
                    if ($statut) {
                        $dossier->refresh()->update([
                            'id_statut_dossier' => $statut->id,
                            'date_cloture'      => $dateJugement,
                        ]);
                    }
                }
            }
        } elseif ($dateProchaine) {
            // Pas de jugement : la prochaine audience est enregistrée comme audience planifiée.
            $this->creerAudience($instance, $juge, 'آخر', $dateProchaine, null);
            $messages[] = 'Audience planifiée créée à la date de date_prochaine_audience';
        }

        return ['importe', implode(' | ', $messages)];
    }

    /** Lie une partie à l'instance si elle n'y figure pas déjà avec cette qualité. */
    private function lierPartie(DossierJudiciaire $dossier, DossierTribunal $instance, Partie $partie, int $idType, Carbon $date): void
    {
        $existe = DB::table('dossier_parties')
            ->where('id_dossier', $dossier->id)
            ->where('id_dossier_tribunal', $instance->id)
            ->where('id_partie', $partie->id)
            ->where('id_type_partie', $idType)
            ->exists();
        if ($existe) {
            return;
        }

        DB::table('dossier_parties')->insert([
            'id_dossier'      => $dossier->id,
            'id_dossier_tribunal' => $instance->id,
            'id_partie'       => $partie->id,
            'id_type_partie'  => $idType,
            'est_institution' => (bool) $partie->est_entraide,
            'date_entree'     => $date->toDateString(),
            'created_at'      => now(),
            'updated_at'      => now(),
        ]);
    }

    private function creerAudience(DossierTribunal $instance, Juge $juge, string $libelleType, Carbon $date, ?Carbon $prochaine): void
    {
        $type = $this->typesAudience->first(fn ($t) => $t->type_audience === $libelleType)
            ?? throw new RuntimeException("Type d'audience introuvable : {$libelleType}");

        $audience = Audience::firstOrCreate(
            [
                'id_dossier_tribunal' => $instance->id,
                'id_type_audience'    => $type->id,
                'date_audience'       => $date->toDateString(),
            ],
            [
                'id_juge'                  => $juge->id,
                'presence_demandeur'       => false,
                'presence_defendeur'       => false,
                'presence_avocat_entraide' => false,
                'date_prochaine_audience'  => $prochaine?->toDateString(),
            ]
        );
        if ($prochaine && ! $audience->date_prochaine_audience) {
            $audience->update(['date_prochaine_audience' => $prochaine->toDateString()]);
        }
    }

    /**
     * Parties du jugement (avec la position مع/ضد pour l'institution), montant condamné
     * et finance — comme JugementController::store.
     *
     * @return string[] messages
     */
    private function enregistrerPartiesEtMontant(Jugement $jugement, array $row, ?Partie $demandeur, ?Partie $defendeur): array
    {
        $messages = [];
        $parties = collect([$demandeur, $defendeur])->filter()->unique('id')->values();

        // Colonne « مع /ضد » (l'espacement de l'en-tête varie)
        $brut = '';
        foreach ($row as $nom => $valeur) {
            if (str_contains($nom, 'مع') && str_contains($nom, 'ضد')) {
                $brut = $valeur;
                break;
            }
        }
        $position = $this->trouverParLibelle($this->positions, 'position', $brut);
        if (! $position && $brut !== '') {
            $messages[] = "Position inconnue : « {$brut} » (مع / ضد attendu)";
        }
        $contre = $position?->position === 'ضد';

        $montant = $this->montant($row['montant'] ?? '');
        $institution = $parties->first(fn ($p) => $p->est_entraide);
        if ($position && ! $institution) {
            $messages[] = 'Aucune partie institution : position مع/ضد non enregistrée';
        }

        // Partie condamnée : l'institution si « ضد », sinon la/les partie(s) adverse(s).
        $condamnees = $contre
            ? $parties->filter(fn ($p) => $p->est_entraide)
            : $parties->filter(fn ($p) => ! $p->est_entraide);
        $part = $montant && $condamnees->isNotEmpty() ? $montant / $condamnees->count() : 0;

        foreach ($parties as $p) {
            $jugement->parties()->attach($p->id, [
                'id_position_institution' => $p->est_entraide ? $position?->id : null,
                'montant_condamne'        => $condamnees->contains('id', $p->id) ? $part : 0,
            ]);
        }

        if ($montant) {
            Finance::create([
                'id_jugement'               => $jugement->id,
                'montant_reclame_demandeur' => $contre ? null : $montant,
                'montant_reclame_defendeur' => $contre ? $montant : null,
                'montant_condamne'          => $montant,
                'montant_paye'              => 0,
                'statut_paiement'           => 'في الانتظار',
            ]);
        }

        return $messages;
    }

    /** « 40,000 » / « 40000,00 » / chiffres arabes → float (null si vide ou nul). */
    private function montant(string $brut): ?float
    {
        $v = preg_replace('/[^\d.,]/', '', $this->chiffresLatins($brut));
        if ($v === '' || $v === null) {
            return null;
        }
        $v = preg_match('/^\d{1,3}(,\d{3})+(\.\d+)?$/', $v) ? str_replace(',', '', $v) : str_replace(',', '.', $v);

        return (float) $v > 0 ? (float) $v : null;
    }

    /**
     * Date d'une cellule : numéro de série Excel, AAAA-MM-JJ ou JJ/MM/AAAA.
     * Un texte non vide mais illisible ajoute un message et donne null.
     */
    private function dateCellule(string $brut, string $colonne, array &$messages): ?Carbon
    {
        $v = $this->chiffresLatins($this->nettoyer($brut));
        if ($v === '') {
            return null;
        }

        if (preg_match('/^\d{5}(\.\d+)?$/', $v)) {
            return Carbon::create(1899, 12, 30)->addDays((int) $v)->startOfDay();
        }
        if (preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})/', $v, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            return Carbon::create((int) $m[1], (int) $m[2], (int) $m[3])->startOfDay();
        }
        if (preg_match('#^(\d{1,2})[/\-.](\d{1,2})[/\-.](\d{4})$#', $v, $m) && checkdate((int) $m[2], (int) $m[1], (int) $m[3])) {
            return Carbon::create((int) $m[3], (int) $m[2], (int) $m[1])->startOfDay();
        }

        $messages[] = "{$colonne} illisible : « {$brut} » (ignorée)";
        return null;
    }

    /** @return array{0:string,1:?string} */
    private function numeroCanonique(string $brut): array
    {
        $numero = NumeroDossier::normaliser($brut);
        if ($numero === null) {
            throw new RuntimeException('Numéro de dossier (ملف عدد) vide');
        }

        $p = explode('/', $numero);
        if (count($p) === 3 && ! $this->anneePlausible($p[0]) && $this->anneePlausible($p[2])) {
            // Ordre inversé (ordre/code/année) : 348/7207/2024 → 2024/7207/348
            $corrige = "{$p[2]}/{$p[1]}/{$p[0]}";
            if (NumeroDossier::estValide($corrige, NumeroDossier::STANDARD)) {
                return [$corrige, "Numéro « {$numero} » inversé, corrigé en « {$corrige} »"];
            }
        }

        if (NumeroDossier::estValide($numero, NumeroDossier::STANDARD)) {
            return [$numero, null];
        }

        if (NumeroDossier::estValide($numero, NumeroDossier::CASSATION)) {
            return [$numero, null];
        }

        throw new RuntimeException("Format de numéro non reconnu : « {$brut} »");
    }

    private function anneePlausible(string $s): bool
    {
        return ctype_digit($s) && (int) $s >= 1990 && (int) $s <= ((int) date('Y') + 1);
    }
}
