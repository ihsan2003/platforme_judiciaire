<?php

namespace App\Http\Controllers;

use App\Models\DossierJudiciaire;
use App\Models\DossierPartie;
use App\Models\DossierTribunal;
use App\Models\TypeAffaire;
use App\Models\StatutDossier;
use App\Models\Tribunal;
use App\Models\TypePartie;
use App\Models\Avocat;
use App\Models\Partie;
use App\Models\DegreeJuridiction;
use App\Models\Jugement;
use App\Models\Region;
use App\Models\TypeDocument;
use App\Http\Requests\Dossiers\StoreDossierRequest;
use App\Http\Requests\Dossiers\UpdateDossierRequest;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class DossierJudiciaireController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->authorizeResource(DossierJudiciaire::class, 'dossier');
    }

    // ================= INDEX =================
    public function index(Request $request)
    {
        $dossiers = DossierJudiciaire::query()
            ->with([
                'typeAffaire',
                'statut',
                'dossierTribunaux.tribunal.province.region',
                'dossierTribunaux.commune.province.region',
                'recours' => fn($q) => $q->latest('date_recours'),
            ])
            ->when($request->type, fn($q, $v) => $q->parType($v))
            ->when($request->statut, fn($q, $v) => $q->whereHas(
                'statut', fn($q) => $q->where('id', $v)
            ))
            ->when($request->search, function ($q, $v) {
                // Le numéro est stocké sans espaces, au niveau de chaque instance
                // (l'ancienne colonne du dossier reste interrogée pour les données historiques).
                $numero = preg_replace('/\s+/u', '', $v);

                $q->where(fn($q) =>
                    $q->whereHas('dossierTribunaux', fn($d) => $d->where('numero_dossier_tribunal', 'like', "%{$numero}%"))
                      ->orWhere('numero_dossier_tribunal', 'like', "%{$v}%")
                      ->orWhere('id', 'like', "%{$v}%")
                );
            })
            ->when($request->date_debut, fn($q, $v) => $q->where('date_ouverture', '>=', $v))
            ->when($request->date_fin, fn($q, $v) => $q->where('date_ouverture', '<=', $v))
            ->sortable([
                'id' => 'id',
                'numero' => fn($q, $dir) => $q->orderBy(
                    DossierTribunal::select('numero_dossier_tribunal')
                        ->whereColumn('dossier_tribunaux.id_dossier', 'dossier_judiciaires.id')
                        ->whereNotNull('numero_dossier_tribunal')
                        ->orderByDesc('date_debut')
                        ->orderByDesc('id')
                        ->limit(1),
                    $dir
                ),
                'type' => fn($q, $dir) => $q->orderBy(
                    TypeAffaire::select('affaire')
                        ->whereColumn('type_affaires.id', 'dossier_judiciaires.id_type_affaire'),
                    $dir
                ),
                'statut' => fn($q, $dir) => $q->orderBy(
                    StatutDossier::select('statut_dossier')
                        ->whereColumn('statut_dossiers.id', 'dossier_judiciaires.id_statut_dossier'),
                    $dir
                ),
                'date' => 'date_ouverture',
                'date_ouverture' => 'date_ouverture',
                'date_recours' => fn($q, $dir) => $q->orderBy(
                    \App\Models\Recours::selectRaw('MAX(date_recours)')
                        ->whereColumn('recours.id_dossier_recours', 'dossier_judiciaires.id'),
                    $dir
                ),
                // Région choisie à la création (via la commune) ; à défaut, celle du tribunal
                'region' => fn($q, $dir) => $q->orderBy(
                    Region::selectRaw('regions.region')
                        ->join('provinces', 'provinces.id_region', '=', 'regions.id')
                        ->leftJoin('communes', 'communes.id_province', '=', 'provinces.id')
                        ->leftJoin('tribunaux', 'tribunaux.id_province', '=', 'provinces.id')
                        ->join('dossier_tribunaux', function ($j) {
                            $j->on('dossier_tribunaux.id_commune', '=', 'communes.id')
                              ->orOn('dossier_tribunaux.id_tribunal', '=', 'tribunaux.id');
                        })
                        ->whereColumn('dossier_tribunaux.id_dossier', 'dossier_judiciaires.id')
                        ->orderByRaw('dossier_tribunaux.id_commune IS NULL')
                        ->limit(1),
                    $dir
                ),
            ], 'id', 'desc')
            ->paginate(15)
            ->withQueryString();

        $typesAffaire = TypeAffaire::orderBy('affaire')->get();
        $statutDossiers = StatutDossier::orderBy('statut_dossier')->get();

        $stats = [
            'total' => DossierJudiciaire::count(),
            'actifs' => DossierJudiciaire::actifs()->count(),
            'ce_mois' => DossierJudiciaire::whereMonth('created_at', now()->month)->count(),
        ];

        return view('dossiers.index', compact('dossiers', 'typesAffaire', 'statutDossiers', 'stats'));
    }

    // ================= CREATE =================
    public function create()
    {
        $typesAffaire = TypeAffaire::orderBy('affaire')->get();
        $typesDocuments   = TypeDocument::orderBy('type_document')->get();
        $regions          = Region::orderBy('region')->get();
        $premierDegre     = DegreeJuridiction::premierDegre();

        // Tribunaux de première instance : champ de recherche indépendant de la province / commune
        $tribunaux = Tribunal::with('province:id,province')
            ->where('id_degre', $premierDegre?->id)
            ->orderBy('nom_tribunal')
            ->get(['id', 'nom_tribunal', 'id_province'])
            ->map(fn ($t) => [
                'id'       => $t->id,
                'nom'      => $t->nom_tribunal,
                'province' => $t->province?->province,
            ])
            ->values();

        return view('dossiers.create', compact('typesAffaire', 'typesDocuments', 'regions', 'premierDegre', 'tribunaux'));
    }

    // ================= STORE =================
    public function store(StoreDossierRequest $request): RedirectResponse
    {
        DB::transaction(function () use ($request) {
            $dossier = DossierJudiciaire::create([
                'objet_litige'            => $request->objet_litige,
                'action_service'          => $request->action_service,
                'id_type_affaire'         => $request->id_type_affaire,
                'date_ouverture'          => $request->date_ouverture,
                'date_cloture'            => $request->date_cloture,
                'created_by'              => Auth::id(),

            ]);

            // Instance de première instance : porte le tribunal et le numéro attribué par cette juridiction.
            DossierTribunal::create([
                'id_dossier'              => $dossier->id,
                'id_tribunal'             => $request->id_tribunal,
                'id_degre'                => DegreeJuridiction::premierDegre()->id,
                'id_commune'              => $request->id_commune ?: null,
                'id_chambre'              => $request->id_chambre ?: null,
                'numero_dossier_tribunal' => $request->numero_dossier_tribunal,
                'date_debut'              => $request->date_ouverture,
            ]);

            if ($request->hasFile('document')) {
                $file = $request->file('document');
                $path = $file->storeAs(
                    "dossiers/{$dossier->id}",
                    time() . '_' . $file->getClientOriginalName(),
                    'local'
                );

                $idTypeDoc = $request->id_type_document
                    ?? TypeDocument::where('type_document', 'وثيقة')->first()?->id
                    ?? TypeDocument::first()?->id;

                $dossier->documents()->create([
                    'titre_document'   => $file->getClientOriginalName(),
                    'date_depot'       => now()->toDateString(),
                    'fichier_path'     => $path,
                    'id_type_document' => $idTypeDoc,
                ]);
            }
        });

        return redirect()->route('dossiers.index')->with('success', 'تم إنشاء الملف بنجاح.');
    }

    // ================= SHOW =================
    public function show(DossierJudiciaire $dossier)
    {
        $dossier->load([
            'typeAffaire',
            'statut',
            'createdBy:id,name',
            'dossierTribunaux.tribunal.typeTribunal',
            'dossierTribunaux.tribunal.province.region',
            'dossierTribunaux.degre',
            'dossierTribunaux.audiences.typeAudience',
            'dossierTribunaux.audiences.juge',
            'dossierTribunaux.jugements.juge',
            'dossierTribunaux.jugements.recours.typeRecours',
            'dossierTribunaux.jugements.executions.statut',
            'dossierTribunaux.jugements.executions.responsable',
            'dossierTribunaux.jugements.finance',
            'dossierTribunaux.jugements.parties',
            'documents.typeDocument',
            'documents.partie',
        ]);

        $dossierParties = DossierPartie::with([
            'partie',
            'typePartie',
            'affectations.avocat',
            'affectations.degre',
        ])
        ->where('id_dossier', $dossier->id)
        ->get();

        // ✅ IMPORTANT: variables conservées (NE PAS SUPPRIMER)
        $tribunaux = Tribunal::with('typeTribunal')->orderBy('nom_tribunal')->get();
        $typesPartie = TypePartie::orderBy('type_partie')->get();
        $avocats = Avocat::orderBy('nom_avocat')->get(); // 🔥 CORRIGÉ
        $degresJuridiction = DegreeJuridiction::orderBy('degre_juridiction')->get();
        $parties = Partie::orderBy('nom_partie')->get();

        $stats = [
            'nb_audiences' => $dossier->dossierTribunaux->flatMap->audiences->count(),
            'nb_jugements' => $dossier->dossierTribunaux->flatMap->jugements->count(),
            'nb_parties' => $dossierParties->count(),
            'nb_tribunaux' => $dossier->dossierTribunaux->count(),
            'nb_documents' => $dossier->documents->count(),
        ];

        $typesDocuments = TypeDocument::all();
        $regions = Region::orderBy('region')->get();

        // Chargé une seule fois pour afficher "الصفة" dans les onglets
        // "الأحكام" et "الوضعية المالية", à partir de
        // $partie->pivot->id_position_institution.
        $positionsInstitution = \App\Models\PositionInstitution::pluck('position', 'id');

        return view('dossiers.show', compact(
            'dossier',
            'dossierParties',
            'tribunaux',
            'typesPartie',
            'avocats', 
            'degresJuridiction',
            'parties',
            'stats',
            'typesDocuments',
            'regions',
            'positionsInstitution'
        ));
    }

    // ================= EDIT =================
    public function edit(DossierJudiciaire $dossier)
    {
        $typesAffaire = TypeAffaire::orderBy('affaire')->get();
        $statutDossiers = StatutDossier::orderBy('statut_dossier')->get();

        $dossier->load([
            'typeAffaire',
            'statut',
            'createdBy:id,name',
            'dossierTribunaux.tribunal',
            'parties',
        ]);

        return view('dossiers.edit', compact('dossier', 'typesAffaire', 'statutDossiers'));
    }

    // ================= UPDATE =================
    public function update(UpdateDossierRequest $request, DossierJudiciaire $dossier): RedirectResponse
    {
        $dossier->update([
            'objet_litige'            => $request->objet_litige,
            'action_service'          => $request->action_service,
            'id_type_affaire'         => $request->id_type_affaire,
            'id_statut_dossier'       => $request->id_statut_dossier,
            'date_ouverture'          => $request->date_ouverture,
            'date_cloture'            => $request->date_cloture,
        ]);

        return redirect()->route('dossiers.show', $dossier)->with('success', 'تم تحديث الملف بنجاح.');
    }

    // ================= CLÔTURER =================
    public function cloturer(DossierJudiciaire $dossier): RedirectResponse
    {
        $this->authorize('update', $dossier);

        if ($dossier->statut?->statut_dossier !== 'تم التنفيذ') {
            return redirect()
                ->route('dossiers.show', $dossier)
                ->with('error', 'لا يمكن إغلاق هذا الملف إلا بعد اكتمال التنفيذ (حالة "تم التنفيذ").');
        }

        $dossier->cloturer();

        return redirect()
            ->route('dossiers.show', $dossier)
            ->with('success', 'تم إغلاق الملف وتحديث حالته إلى "حفظ" بنجاح.');
    }

    // ================= DESTROY =================
    public function destroy(DossierJudiciaire $dossier): RedirectResponse
    {
        $executionEnCours = $dossier->jugements()
            ->whereHas('executions', fn($q) =>
                $q->whereHas('statut', fn($q) =>
                    $q->where('statut_execution', 'En cours')
                )
            )
            ->exists();

        if ($executionEnCours) {
            return redirect()
                ->route('dossiers.show', $dossier)
                ->with('error', 'لا يمكن أرشفة هذا الملف لأن هناك تنفيذًا قيد التنفيذ.');
        }

        $numero = $dossier->numero_dossier_tribunal;
        $dossier->delete();

        return redirect()
            ->route('dossiers.index')
            ->with('success', "تم أرشفة الملف « {$numero} » بنجاح.");
    }

    
}