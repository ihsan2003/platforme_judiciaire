<?php
// app/Http/Controllers/DashboardController.php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Audience;
use App\Models\Avertissement;
use Illuminate\Database\Eloquent\Builder;
use App\Models\StatutAvertissement;
use App\Models\DossierJudiciaire;
use App\Models\DossierTribunal;
use App\Models\Execution;
use App\Models\Jugement;
use App\Models\Reclamation;
use App\Models\StatutDossier;
use App\Models\Finance;
use App\Models\TypeAffaire;

class DashboardController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index()
    {
        // ─── DOSSIERS ───────────────────────────────────────────────
        // Regroupement des statuts (statut_dossiers.statut_dossier) par catégorie
        // affichée sur le tableau de bord. Les 3 groupes ci-dessous forment une
        // partition complète des 9 statuts saisis dans StatutDossierSeeder/DataSeeder :
        // النشطة (5) + المحكومة (3) + حفظ (1) = تام. On ne réutilise pas le scope
        // DossierJudiciaire::actifs() (qui exclut uniquement "حفظ" et sert ailleurs
        // — Avocat, JugementController) pour ne pas changer son comportement existant.
        $statutsActifs = [
            'جاري',
            'في طور الاستئناف',
            'في طور النقض',
            'في طور التعرض',
            'في طور إعادة النظر',
        ];
        $statutsEnReexamen = ['في طور إعادة النظر'];               // قيد النظر
        $statutsJuges      = ['تم الحكم', 'تم التنفيذ', 'قيد التنفيذ']; // المحكومة

        $dossiersMoisActuel = DossierJudiciaire::whereYear('date_ouverture', now()->year)
            ->whereMonth('date_ouverture', now()->month)
            ->count();

        $dossiersMoisPrecedent = DossierJudiciaire::whereYear('date_ouverture', now()->subMonthNoOverflow()->year)
            ->whereMonth('date_ouverture', now()->subMonthNoOverflow()->month)
            ->count();

        $croissanceTotal = $dossiersMoisPrecedent > 0
            ? round((($dossiersMoisActuel - $dossiersMoisPrecedent) / $dossiersMoisPrecedent) * 100, 1)
            : ($dossiersMoisActuel > 0 ? 100.0 : 0.0);

        $jugementsCetteSemaine = Jugement::whereBetween('date_jugement', [now()->startOfWeek(), now()->endOfWeek()])->count();

        // Comparaison réelle à la semaine précédente : avant on affichait "up=true"
        // dès qu'il y avait ≥1 jugement cette semaine (toujours vert dès qu'il y a
        // de l'activité, jamais de flèche rouge, sans aucune comparaison).
        $jugementsSemainePrecedente = Jugement::whereBetween('date_jugement', [
                now()->subWeek()->startOfWeek(),
                now()->subWeek()->endOfWeek(),
            ])->count();

        $upJugements = $jugementsCetteSemaine > $jugementsSemainePrecedente
            ? true
            : ($jugementsCetteSemaine < $jugementsSemainePrecedente ? false : null);

        // ─── Comparaisons mois actuel / mois précédent pour les autres cartes ──
        // Même principe que $dossiersMoisPrecedent / $croissanceTotal ci-dessus,
        // appliqué à "actifs", "en_cours" (réexamen) et "exécutions" pour que
        // toutes les cartes aient une vraie flèche de tendance, comme la carte "jugés".
        $moisPrecedentAnnee = now()->subMonthNoOverflow()->year;
        $moisPrecedentMois  = now()->subMonthNoOverflow()->month;

        $actifsCeMois = DossierJudiciaire::whereHas('statut', fn ($q) => $q->whereIn('statut_dossier', $statutsActifs))
            ->whereYear('date_ouverture', now()->year)
            ->whereMonth('date_ouverture', now()->month)
            ->count();
        $actifsMoisPrecedent = DossierJudiciaire::whereHas('statut', fn ($q) => $q->whereIn('statut_dossier', $statutsActifs))
            ->whereYear('date_ouverture', $moisPrecedentAnnee)
            ->whereMonth('date_ouverture', $moisPrecedentMois)
            ->count();
        $upActifs = $actifsCeMois > $actifsMoisPrecedent
            ? true
            : ($actifsCeMois < $actifsMoisPrecedent ? false : null);

        $enCoursCeMois = DossierJudiciaire::whereHas('statut', fn ($q) => $q->whereIn('statut_dossier', $statutsEnReexamen))
            ->whereYear('date_ouverture', now()->year)
            ->whereMonth('date_ouverture', now()->month)
            ->count();
        $enCoursMoisPrecedent = DossierJudiciaire::whereHas('statut', fn ($q) => $q->whereIn('statut_dossier', $statutsEnReexamen))
            ->whereYear('date_ouverture', $moisPrecedentAnnee)
            ->whereMonth('date_ouverture', $moisPrecedentMois)
            ->count();
        $upEnCours = $enCoursCeMois > $enCoursMoisPrecedent
            ? true
            : ($enCoursCeMois < $enCoursMoisPrecedent ? false : null);

        $executionsCeMois = Execution::whereYear('created_at', now()->year)
            ->whereMonth('created_at', now()->month)
            ->count();
        $executionsMoisPrecedent = Execution::whereYear('created_at', $moisPrecedentAnnee)
            ->whereMonth('created_at', $moisPrecedentMois)
            ->count();
        $upExecutions = $executionsCeMois > $executionsMoisPrecedent
            ? true
            : ($executionsCeMois < $executionsMoisPrecedent ? false : null);

        $dossiers = [
            'total'              => DossierJudiciaire::count(),
            'actifs'             => DossierJudiciaire::whereHas('statut', fn ($q) => $q->whereIn('statut_dossier', $statutsActifs))->count(),
            'en_cours'           => DossierJudiciaire::whereHas('statut', fn ($q) => $q->whereIn('statut_dossier', $statutsEnReexamen))->count(),
            'juges'              => DossierJudiciaire::whereHas('statut', fn ($q) => $q->whereIn('statut_dossier', $statutsJuges))->count(),
            'executions'         => Execution::count(),
            'ce_mois'            => $dossiersMoisActuel,
            'croissance_pct'     => $croissanceTotal,
            'actifs_ce_mois'     => $actifsCeMois,
            'up_actifs'          => $upActifs,
            'en_cours_ce_mois'   => $enCoursCeMois,
            'up_en_cours'        => $upEnCours,
            'jugements_semaine'  => $jugementsCetteSemaine,
            'up_jugements'       => $upJugements,
            'executions_ce_mois' => $executionsCeMois,
            'up_executions'      => $upExecutions,
        ];

        // ─── RÉCLAMATIONS ────────────────────────────────────────────
        // Idem, un seul groupBy au lieu de 4 requêtes whereHas répétées
        $statsReclamations = Reclamation::query()
            ->join('statut_reclamations', 'reclamations.id_statut_reclamation', '=', 'statut_reclamations.id')
            ->selectRaw('statut_reclamations.statut_reclamation, COUNT(*) as total')
            ->groupBy('statut_reclamations.statut_reclamation')
            ->pluck('total', 'statut_reclamation');

        // Les vrais statuts (seeder) sont en arabe : 'قيد المعالجة', 'تمت المعالجة',
        // 'مغلقة' — le code cherchait des libellés français ('En cours', 'Reçue',
        // 'Clôturée') qui n'existent dans aucune ligne de statut_reclamations,
        // donc ces compteurs (dont l'alerte "شكايات قيد المعالجة") tombaient
        // toujours à 0.
        $reclamationsEnCoursActuel = $statsReclamations->get('قيد المعالجة', 0);

        // Le trend affichait le nombre de réclamations "en cours" (un statut,
        // pas une évolution). Ici on compare le total des réclamations reçues
        // ce mois-ci au total reçu le mois précédent (basé sur date_reception),
        // exactement comme pour la carte "إجمالي الملفات".
        $reclamationsMoisActuel = Reclamation::whereYear('date_reception', now()->year)
            ->whereMonth('date_reception', now()->month)
            ->count();

        $reclamationsMoisPrecedent = Reclamation::whereYear('date_reception', $moisPrecedentAnnee)
            ->whereMonth('date_reception', $moisPrecedentMois)
            ->count();

        $croissanceReclamations = $reclamationsMoisPrecedent > 0
            ? round((($reclamationsMoisActuel - $reclamationsMoisPrecedent) / $reclamationsMoisPrecedent) * 100, 1)
            : ($reclamationsMoisActuel > 0 ? 100.0 : 0.0);

        // Pour les réclamations, une baisse est une bonne nouvelle (vert) et une
        // hausse une mauvaise nouvelle (rouge) — inverse du sens habituel. On
        // garde toutefois une flèche qui reflète le sens réel du nombre (↑ si
        // ça augmente, ↓ si ça diminue), seule la couleur est inversée.
        $arrowReclamations = $croissanceReclamations > 0
            ? true
            : ($croissanceReclamations < 0 ? false : null);

        $upReclamations = $croissanceReclamations < 0
            ? true
            : ($croissanceReclamations > 0 ? false : null);

        $reclamations = [
            'total'          => Reclamation::count(),
            'traitees'       => $statsReclamations->get('تمت المعالجة', 0),
            'en_cours'       => $reclamationsEnCoursActuel,
            'cloturees'      => $statsReclamations->get('مغلقة', 0),
            'ce_mois'        => $reclamationsMoisActuel,
            'croissance_pct' => $croissanceReclamations,
            'up_pct'         => $upReclamations,
            'arrow_pct'      => $arrowReclamations,
        ];

        // ─── ALERTES / AGENDA ─────────────────────────────────────────
        // Audiences à venir dans les 7 prochains jours, chargées avec relations
        $audiencesAVenir = Audience::with([
                'dossierTribunal.dossier',
                'dossierTribunal.tribunal',
                'juge',
                'typeAudience',
            ])
            ->whereBetween('date_audience', [today(), today()->addDays(7)])
            ->orderBy('date_audience')
            ->limit(10)
            ->get();

        $alertes = [
            'audiences_proches'       => $audiencesAVenir->count(),
            'jugements_non_definitifs'=> Jugement::where('est_definitif', false)->count(),
            'reclamations_en_cours'    => $reclamations['en_cours'],
        ];

        // ─── DERNIERS DOSSIERS ────────────────────────────────────────
        $derniersDossiers = DossierJudiciaire::with(['typeAffaire', 'statut', 'dossierTribunaux.tribunal'])
            ->latest()
            ->limit(5)
            ->get();

        // ─── ÉVOLUTION MENSUELLE (12 derniers mois) ───────────────────────
        // Requête groupée par mois : beaucoup plus efficace que 12 requêtes
        $evolutionRaw = \App\Models\DossierJudiciaire::query()
            ->selectRaw("DATE_FORMAT(date_ouverture, '%Y-%m') as mois, COUNT(*) as total")
            ->where('date_ouverture', '>=', now()->subMonths(11)->startOfMonth())
            ->whereNotNull('date_ouverture')
            ->groupBy('mois')
            ->orderBy('mois')
            ->pluck('total', 'mois');
        
        // Construire un tableau complet des 12 mois (avec 0 si aucun dossier)
        $evolutionLabels = [];
        $evolutionValues = [];
        
        for ($i = 11; $i >= 0; $i--) {
            $date  = now()->subMonths($i);
            $key   = $date->format('Y-m');
            $label = $date->translatedFormat('M Y'); // ex: "Jan 2025"
        
            $evolutionLabels[] = $label;
            $evolutionValues[] = (int) $evolutionRaw->get($key, 0);
        }
        
        $evolutionMois = [
            'labels' => $evolutionLabels,
            'values' => $evolutionValues,
        ];

        // ─── 1. DOSSIERS PAR TYPE D'AFFAIRE ──────────────────────────────────────────
        // Une seule requête groupée — on récupère le libellé + le count
        $statsDossierParAffaire = \App\Models\DossierJudiciaire::query()
            ->join('type_affaires', 'dossier_judiciaires.id_type_affaire', '=', 'type_affaires.id')
            ->selectRaw('type_affaires.affaire, COUNT(*) as total')
            ->groupBy('type_affaires.affaire')
            ->orderByDesc('total')
            ->get();
        
        $totalDossiersAffaire = $statsDossierParAffaire->sum('total');
        
        $dossiersParAffaire = [
            'labels'      => $statsDossierParAffaire->pluck('affaire')->toArray(),
            'values'      => $statsDossierParAffaire->pluck('total')->map(fn($v) => (int)$v)->toArray(),
            'pourcentages'=> $statsDossierParAffaire->map(fn($r) =>
                $totalDossiersAffaire > 0
                    ? round($r->total / $totalDossiersAffaire * 100, 1)
                    : 0
            )->toArray(),
            'total'       => $totalDossiersAffaire,
        ];
        
        // ─── 2. RÉSULTATS POUR / CONTRE / PARTIEL DE L'ÉTABLISSEMENT ─────────────────
        // On utilise directement la donnée saisie dans jugement_parties.id_position_institution
        // (مع / ضد / جزئي), renseignée UNIQUEMENT sur la ligne de la partie de
        // l'établissement (parties.est_entraide = true) — voir JugementController::store().
        // C'est la source de vérité : plus fiable qu'une déduction, et couvre le "جزئي".
        
        $positionStats = \App\Models\JugementPartie::query()
            ->join('parties', 'jugement_parties.id_partie', '=', 'parties.id')
            ->join('position_institutions', 'jugement_parties.id_position_institution', '=', 'position_institutions.id')
            ->where('parties.est_entraide', true)
            ->selectRaw('position_institutions.position, COUNT(*) as total, SUM(jugement_parties.montant_condamne) as montant')
            ->groupBy('position_institutions.position')
            ->get()
            ->keyBy('position');
        
        // مع = pour, ضد = contre
        $pour    = (int) ($positionStats->get('مع')->total ?? 0);
        $contre  = (int) ($positionStats->get('ضد')->total ?? 0);
        
        $totalResultats = $pour + $contre;
        
        $resultatsJugements = [
            'pour'            => $pour,
            'contre'          => $contre,
            'total'           => $totalResultats,
            'pct_pour'        => $totalResultats > 0 ? round($pour / $totalResultats * 100, 1) : 0,
            'pct_contre'      => $totalResultats > 0 ? round($contre / $totalResultats * 100, 1) : 0,
        ];
        
        // ─── 3. MONTANTS FINANCIERS PAR POSITION (POUR / CONTRE / PARTIEL) ───────────
        // On ne prend en compte, par dossier, que le DERNIER jugement valide —
        // même règle que DossierJudiciaire::jugementValid / financeValide (plus
        // haut degré de juridiction, puis date la plus récente) — au lieu de
        // sommer tous les jugements/finances du dossier : un dossier peut avoir
        // plusieurs jugements (appel, cassation, réexamen...) et seul le
        // dernier montant jugé doit compter dans la khilasa financière.

        $positionsInstitutionFinance = \App\Models\PositionInstitution::pluck('position', 'id');

        $dossiersAvecJugements = DossierJudiciaire::query()
            ->whereHas('dossierTribunaux.jugements.finance', fn ($q) => $q->whereNotNull('montant_condamne'))
            ->with([
                'dossierTribunaux.degre',
                'dossierTribunaux.jugements.finance',
                'dossierTribunaux.jugements.parties',
            ])
            ->get();

        $montantTotal   = 0.0;
        $montantPaye    = 0.0;
        $montantPour    = 0.0;
        $montantContre  = 0.0;
        $montantPartiel = 0.0;
        $nbDossiersFin  = 0;
        $mensuel        = [];
        $financesJours  = [];

        foreach ($dossiersAvecJugements as $dossierFin) {
            $jugementValide = $dossierFin->jugementValid;
            $finance        = $jugementValide?->finance;

            if (! $finance || $finance->montant_condamne === null) {
                continue; // le dernier jugement valide n'a pas (encore) de finance chiffrée
            }

            $montantTotal += (float) $finance->montant_condamne;
            $montantPaye  += (float) ($finance->montant_paye ?? 0);
            $nbDossiersFin++;

            if ($jugementValide->date_jugement) {
                $mois = $jugementValide->date_jugement->format('Y-m');
                $mensuel[$mois] = ($mensuel[$mois] ?? 0) + (float) $finance->montant_condamne;

                $jour = $jugementValide->date_jugement->format('Y-m-d');
                $financesJours[$jour] = round(($financesJours[$jour] ?? 0) + (float) $finance->montant_condamne, 2);
            }

            // On répartit le MONTANT TOTAL de la finance (toujours renseigné)
            // dans le panier pour/contre selon la position déclarée de
            // l'établissement — et non le montant individuel de sa propre ligne
            // dans jugement_parties, qui reste souvent vide (le montant est en
            // général saisi sur la ligne de la partie adverse, pas sur la
            // ligne de l'établissement), ce qui faisait toujours ressortir 0.
            $partieEtab = $jugementValide->parties->first(fn ($p) => $p->est_entraide);
            $position   = $partieEtab
                ? $positionsInstitutionFinance->get($partieEtab->pivot->id_position_institution)
                : null;

            match ($position) {
                'مع'    => $montantPour    += (float) $finance->montant_condamne,
                'ضد'    => $montantContre  += (float) $finance->montant_condamne,
                'جزئي'  => $montantPartiel += (float) $finance->montant_condamne,
                default => null,
            };
        }

        $montantRestant = max(0, $montantTotal - $montantPaye);

        $statsFinancesGraphe = [
            'montant_total'   => $montantTotal,
            'montant_pour'    => $montantPour,
            'montant_contre'  => $montantContre,
            'montant_paye'    => $montantPaye,
            'montant_restant' => $montantRestant,
            'nb_dossiers'     => $nbDossiersFin,
            // Ventilation mensuelle des condamnations (12 derniers mois), basée
            // uniquement sur le dernier jugement valide de chaque dossier.
            'mensuel'         => collect($mensuel),
        ];
        
        // Construire les labels/values pour le graphe mensuel
        $financesMensuelLabels = [];
        $financesMensuelValues = [];
        for ($i = 11; $i >= 0; $i--) {
            $date  = now()->subMonths($i);
            $key   = $date->format('Y-m');
            $financesMensuelLabels[] = $date->translatedFormat('M Y');
            $financesMensuelValues[] = round((float) $statsFinancesGraphe['mensuel']->get($key, 0), 2);
        }
        $statsFinancesGraphe['mensuel_labels'] = $financesMensuelLabels;
        $statsFinancesGraphe['mensuel_values'] = $financesMensuelValues;
        unset($statsFinancesGraphe['mensuel']); // on garde seulement les arrays sérialisables

        // ─── 4. PRÉSENCE DE L'AVOCAT DANS LES AUDIENCES ──────────────────────
        // On ne compte que les audiences déjà tenues (date_audience passée) :
        // les audiences à venir ont "presence_avocat_entraide" à false par
        // défaut (valeur non encore renseignée), ce qui fausserait le taux
        // si on les incluait.
        $audiencesPassees = Audience::where('date_audience', '<=', now())->count();

        $avocatPresent = Audience::where('date_audience', '<=', now())
            ->where('presence_avocat_entraide', true)
            ->count();

        $avocatAbsent = max(0, $audiencesPassees - $avocatPresent);

        $statsPresenceAvocat = [
            'labels'      => ['حاضر', 'غائب'],
            'values'      => [$avocatPresent, $avocatAbsent],
            'total'       => $audiencesPassees,
            'present'     => $avocatPresent,
            'absent'      => $avocatAbsent,
            'pct_present' => $audiencesPassees > 0 ? round($avocatPresent / $audiencesPassees * 100, 1) : 0,
        ];

        // ─── 5. RÉCLAMATIONS PAR TYPE ─────────────────────────────────────────
        $statsReclamationsParType = Reclamation::query()
            ->join('type_reclamations', 'reclamations.id_type_reclamation', '=', 'type_reclamations.id')
            ->selectRaw('type_reclamations.type_reclamation, COUNT(*) as total')
            ->groupBy('type_reclamations.type_reclamation')
            ->orderByDesc('total')
            ->get();

        $reclamationsParType = [
            'labels' => $statsReclamationsParType->pluck('type_reclamation')->toArray(),
            'values' => $statsReclamationsParType->pluck('total')->map(fn ($v) => (int) $v)->toArray(),
        ];

        // Séries journalières (jour => total) pour les filtres année / mois des graphes d'évolution :
        // l'agrégation par mois ou par jour est faite côté navigateur.
        $evolutions = [
            'dossiers'       => $this->serieJournaliere(DossierJudiciaire::query(), 'date_ouverture'),
            'avertissements' => $this->serieJournaliere(Avertissement::query(), 'date_avertissement'),
            'reclamations'   => $this->serieJournaliere(Reclamation::query(), 'date_reception'),
            'finances'       => $financesJours,
        ];

        $parAnneeRec = [];
        Reclamation::query()
            ->join('type_reclamations', 'reclamations.id_type_reclamation', '=', 'type_reclamations.id')
            ->whereNotNull('reclamations.date_reception')
            ->selectRaw('type_reclamations.type_reclamation as libelle, YEAR(reclamations.date_reception) as annee, COUNT(*) as total')
            ->groupBy('libelle', 'annee')
            ->get()
            ->each(function ($l) use (&$parAnneeRec) { $parAnneeRec[(int) $l->annee][$l->libelle] = (int) $l->total; });
        krsort($parAnneeRec);
        $reclamationsParType['par_annee'] = (object) array_map(
            fn ($parType) => array_map(fn ($lib) => $parType[$lib] ?? 0, $reclamationsParType['labels']),
            $parAnneeRec
        );

        $avertissements = $this->statsAvertissements($moisPrecedentAnnee, $moisPrecedentMois);
        $detail         = $this->donneesDetaillees();

        return view('dashboard.index', compact(
            'dossiers',
            'reclamations',
            'avertissements',
            'detail',
            'alertes',
            'audiencesAVenir',
            'derniersDossiers',
            'evolutionMois',
            'dossiersParAffaire',     
            'resultatsJugements',     
            'statsFinancesGraphe',
            'statsPresenceAvocat',    
            'reclamationsParType',
            'evolutions',    
        ));

    }

    // ═══════════════════════════════════════════════════════════════
    //  AVERTISSEMENTS (إنذارات) : cartes
    // ═══════════════════════════════════════════════════════════════
    private function statsAvertissements(int $anneePrec, int $moisPrec): array
    {
        $parStatut = Avertissement::query()
            ->join('statut_avertissements', 'avertissements.id_statut_avertissement', '=', 'statut_avertissements.id')
            ->selectRaw('statut_avertissements.statut_avertissement as statut, COUNT(*) as total')
            ->groupBy('statut')
            ->pluck('total', 'statut');

        $ceMois = Avertissement::whereYear('date_avertissement', now()->year)
            ->whereMonth('date_avertissement', now()->month)->count();
        $moisPrecedent = Avertissement::whereYear('date_avertissement', $anneePrec)
            ->whereMonth('date_avertissement', $moisPrec)->count();

        $croissance = $moisPrecedent > 0
            ? round((($ceMois - $moisPrecedent) / $moisPrecedent) * 100, 1)
            : ($ceMois > 0 ? 100.0 : 0.0);

        $total = Avertissement::count();
        $avecJugement = Avertissement::whereHas('jugements')->count();

        return [
            'total'          => $total,
            'en_cours'       => (int) $parStatut->get(StatutAvertissement::DEFAUT, 0),
            'classes'        => (int) $parStatut->get(StatutAvertissement::CLASSEMENT, 0),
            'avec_jugement'  => $avecJugement,
            'sans_jugement'  => max(0, $total - $avecJugement),
            'ce_mois'        => $ceMois,
            'croissance_pct' => $croissance,
            // Comme pour les réclamations : une hausse n'est pas une bonne nouvelle (couleur inversée)
            'arrow_pct'      => $croissance > 0 ? true : ($croissance < 0 ? false : null),
            'up_pct'         => $croissance < 0 ? true : ($croissance > 0 ? false : null),
        ];
    }

    // ═══════════════════════════════════════════════════════════════
    //  Graphes détaillés. Format commun : ['labels' => [...], 'values' => [...]]
    // ═══════════════════════════════════════════════════════════════
    private function donneesDetaillees(): array
    {
        // إنذارات par type, année par année : [année => valeurs alignées sur les libellés du total]
        $typesAve = $this->repartition(
            Avertissement::query()->leftJoin('type_affaires', 'avertissements.id_type_affaire', '=', 'type_affaires.id'),
            'type_affaires.affaire'
        );
        $parAnneeAve = [];
        Avertissement::query()
            ->leftJoin('type_affaires', 'avertissements.id_type_affaire', '=', 'type_affaires.id')
            ->whereNotNull('avertissements.date_avertissement')
            ->selectRaw("COALESCE(type_affaires.affaire, 'غير محدد') as libelle, YEAR(avertissements.date_avertissement) as annee, COUNT(*) as total")
            ->groupBy('libelle', 'annee')
            ->get()
            ->each(function ($l) use (&$parAnneeAve) { $parAnneeAve[(int) $l->annee][$l->libelle] = (int) $l->total; });
        krsort($parAnneeAve);
        $typesAve['par_annee'] = (object) array_map(
            fn ($parType) => array_map(fn ($lib) => $parType[$lib] ?? 0, $typesAve['labels']),
            $parAnneeAve
        );

        return [
            'dossiers_degre' => $this->repartition(
                DossierTribunal::query()->join('degre_juridictions', 'dossier_tribunaux.id_degre', '=', 'degre_juridictions.id'),
                'degre_juridictions.degre_juridiction'
            ),
            'reclamations_reclamant' => $this->repartition(
                Reclamation::query()
                    ->join('parties', 'reclamations.id_partie_reclamant', '=', 'parties.id')
                    ->join('categorie_parties', 'parties.id_categorie_partie', '=', 'categorie_parties.id'),
                'categorie_parties.categorie_partie'
            ),
            'avertissements_statut' => $this->repartition(
                Avertissement::query()->leftJoin('statut_avertissements', 'avertissements.id_statut_avertissement', '=', 'statut_avertissements.id'),
                'statut_avertissements.statut_avertissement'
            ),
            'avertissements_type' => $typesAve,
            'avertissements_mensuel' => $this->serieMensuelle(Avertissement::query(), 'avertissements.date_avertissement'),
            'affaire_comparaison'    => $this->comparaisonParTypeAffaire(),
        ];
    }

    /**
     * ملفات / شكايات / إنذارات côte à côte, par نوعية الملف (type d'affaire).
     * Seuls les types qui ont au moins une ligne sont gardés, du plus au moins fréquent.
     * Les réclamations n'ont un type d'affaire que lorsqu'elles sont judiciaires.
     */
    private function comparaisonParTypeAffaire(): array
    {
        $compter = fn (Builder $q) => $q->whereNotNull('id_type_affaire')
            ->selectRaw('id_type_affaire, COUNT(*) as total')
            ->groupBy('id_type_affaire')
            ->pluck('total', 'id_type_affaire');

        $dossiers       = $compter(DossierJudiciaire::query());
        $reclamations   = $compter(Reclamation::query());
        $avertissements = $compter(Avertissement::query());

        $types = TypeAffaire::pluck('affaire', 'id')
            ->map(fn ($libelle, $id) => [
                'id' => $id,
                'libelle' => $libelle,
                'd' => (int) $dossiers->get($id, 0),
                'r' => (int) $reclamations->get($id, 0),
                'a' => (int) $avertissements->get($id, 0),
            ])
            ->filter(fn ($t) => $t['d'] + $t['r'] + $t['a'] > 0)
            ->sortByDesc(fn ($t) => $t['d'] + $t['r'] + $t['a'])
            ->values();

        // Même répartition, année par année (valeurs alignées sur les libellés ci-dessus) : [année => [[d…], [r…], [a…]]]
        $parAnnee = function (Builder $q, string $colonneDate) {
            $res = [];
            $q->whereNotNull('id_type_affaire')->whereNotNull($colonneDate)
                ->selectRaw("id_type_affaire, YEAR({$colonneDate}) as annee, COUNT(*) as total")
                ->groupBy('id_type_affaire', 'annee')
                ->get()
                ->each(function ($l) use (&$res) { $res[(int) $l->annee][(int) $l->id_type_affaire] = (int) $l->total; });
            return $res;
        };
        $brut = [
            0 => $parAnnee(DossierJudiciaire::query(), 'date_ouverture'),
            1 => $parAnnee(Reclamation::query(), 'date_reception'),
            2 => $parAnnee(Avertissement::query(), 'date_avertissement'),
        ];
        $annees = collect($brut)->flatMap(fn ($x) => array_keys($x))->unique()->sortDesc()->values();
        $ids = $types->pluck('id')->all();
        $parAnneeSeries = [];
        foreach ($annees as $an) {
            $parAnneeSeries[$an] = array_map(
                fn ($k) => array_map(fn ($id) => $brut[$k][$an][$id] ?? 0, $ids),
                [0, 1, 2]
            );
        }

        return [
            'labels' => $types->pluck('libelle')->all(),
            'series' => [
                ['name' => 'الملفات',   'values' => $types->pluck('d')->all()],
                ['name' => 'الشكايات',  'values' => $types->pluck('r')->all()],
                ['name' => 'الإنذارات', 'values' => $types->pluck('a')->all()],
            ],
            'par_annee' => (object) $parAnneeSeries,
        ];
    }

    /**
     * Répartition « libellé → nombre » (tri décroissant, limitée à $limite lignes).
     * Un libellé vide (jointure gauche sans correspondance) devient « غير محدد ».
     */
    private function repartition(Builder $query, string $colonneLibelle, ?int $limite = null): array
    {
        $lignes = $query
            ->selectRaw("COALESCE({$colonneLibelle}, 'غير محدد') as libelle, COUNT(*) as total")
            ->groupBy('libelle')
            ->orderByDesc('total')
            ->when($limite, fn ($q) => $q->limit($limite))
            ->get();

        return [
            'labels' => $lignes->pluck('libelle')->all(),
            'values' => $lignes->pluck('total')->map(fn ($v) => (int) $v)->all(),
        ];
    }

    /** Nombre de lignes par mois sur les 12 derniers mois (mois sans ligne = 0). */
    /** Totaux par jour (Y-m-d => nombre), sans limite de période. */
    private function serieJournaliere(Builder $query, string $colonneDate): array
    {
        return $query
            ->whereNotNull($colonneDate)
            ->selectRaw("DATE({$colonneDate}) as jour, COUNT(*) as total")
            ->groupBy('jour')
            ->pluck('total', 'jour')
            ->map(fn ($v) => (int) $v)
            ->toArray();
    }

    private function serieMensuelle(Builder $query, string $colonneDate): array
    {
        $brut = $query
            ->whereNotNull($colonneDate)
            ->where($colonneDate, '>=', now()->subMonths(11)->startOfMonth())
            ->selectRaw("DATE_FORMAT({$colonneDate}, '%Y-%m') as mois, COUNT(*) as total")
            ->groupBy('mois')
            ->pluck('total', 'mois');

        $labels = [];
        $values = [];
        for ($i = 11; $i >= 0; $i--) {
            $date     = now()->subMonths($i);
            $labels[] = $date->translatedFormat('M Y');
            $values[] = (int) $brut->get($date->format('Y-m'), 0);
        }

        return ['labels' => $labels, 'values' => $values];
    }

    public function dossiersParRegion(Request $request): JsonResponse
    {
        // Années disponibles (ملفات / شكايات / إنذارات confondus)
        $annees = collect([
            DB::table('dossier_judiciaires')->selectRaw('DISTINCT YEAR(date_ouverture) as a')->whereNotNull('date_ouverture')->pluck('a'),
            DB::table('reclamations')->whereNull('deleted_at')->selectRaw('DISTINCT YEAR(date_reception) as a')->whereNotNull('date_reception')->pluck('a'),
            DB::table('avertissements')->whereNull('deleted_at')->selectRaw('DISTINCT YEAR(date_avertissement) as a')->whereNotNull('date_avertissement')->pluck('a'),
        ])->flatten()->map(fn ($a) => (int) $a)->unique()->sortDesc()->values();

        // Sans paramètre (ou valeur inconnue) : total toutes années confondues
        $annee = (int) $request->query('annee', 0);
        $annee = $annees->contains($annee) ? $annee : null;

        // On part de la table 'regions' pour être sûr de toutes les avoir
        $data = DB::table('regions')
            ->leftJoin('provinces', 'regions.id', '=', 'provinces.id_region')
            ->leftJoin('tribunaux', 'provinces.id', '=', 'tribunaux.id_province')
            ->select(
                'regions.id',
                'regions.region as nom_region',
                DB::raw('COUNT(DISTINCT tribunaux.id) as total_tribunaux')
            )
            ->groupBy('regions.id', 'regions.region')
            ->orderBy('regions.id')
            ->get();

        // Dossiers : région de la commune choisie à la création ; à défaut, région de la province du tribunal
        $dossiers = DB::table('dossier_tribunaux')
            ->leftJoin('communes', 'communes.id', '=', 'dossier_tribunaux.id_commune')
            ->join('tribunaux', 'tribunaux.id', '=', 'dossier_tribunaux.id_tribunal')
            ->join('provinces', 'provinces.id', '=', DB::raw('COALESCE(communes.id_province, tribunaux.id_province)'))
            ->join('dossier_judiciaires', 'dossier_judiciaires.id', '=', 'dossier_tribunaux.id_dossier')
            ->when($annee, fn ($q) => $q->whereRaw('YEAR(dossier_judiciaires.date_ouverture) = ?', [$annee]))
            ->selectRaw('provinces.id_region as id_region, COUNT(DISTINCT dossier_judiciaires.id) as total')
            ->groupBy('provinces.id_region')
            ->pluck('total', 'id_region');

        // Réclamations et avertissements : région de la commune choisie, à défaut de leur province
        $parRegion = fn (string $table, string $colonneDate) => DB::table($table)
            ->leftJoin('communes', 'communes.id', '=', "{$table}.id_commune")
            ->join('provinces', 'provinces.id', '=', DB::raw("COALESCE(communes.id_province, {$table}.id_province)"))
            ->whereNull("{$table}.deleted_at")
            ->when($annee, fn ($q) => $q->whereRaw("YEAR({$table}.{$colonneDate}) = ?", [$annee]))
            ->selectRaw('provinces.id_region as id_region, COUNT(*) as total')
            ->groupBy('provinces.id_region')
            ->pluck('total', 'id_region');

        $reclamations   = $parRegion('reclamations', 'date_reception');
        $avertissements = $parRegion('avertissements', 'date_avertissement');

        $data->each(function ($ligne) use ($dossiers, $reclamations, $avertissements) {
            $ligne->total_dossiers       = (int) $dossiers->get($ligne->id, 0);
            $ligne->total_reclamations   = (int) $reclamations->get($ligne->id, 0);
            $ligne->total_avertissements = (int) $avertissements->get($ligne->id, 0);
        });

        return response()->json(['annee' => $annee, 'annees' => $annees, 'regions' => $data]);
    }
}