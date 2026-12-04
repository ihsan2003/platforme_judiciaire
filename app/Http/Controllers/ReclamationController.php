<?php

namespace App\Http\Controllers;

use App\Models\Commune;
use App\Models\DegreeJuridiction;
use App\Models\Juge;
use App\Models\Partie;
use App\Models\Province;
use App\Models\Region;
use App\Models\Reclamation;
use App\Models\TypeJugement;
use App\Models\StatutReclamation;
use App\Models\CategoriePartie;
use App\Models\TypeReclamation;
use App\Models\TypeAction;
use App\Models\TypeAffaire;
use App\Models\Tribunal;
use App\Models\Structure;
use App\Models\TypeDocument;
use App\Models\ActionReclamation;
use App\Models\Document;
use App\Rules\Telephone;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ReclamationController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('role:admin')->only('destroy');
    }

    // ─────────────────────────────────────────
    // INDEX
    // ─────────────────────────────────────────
    public function index(Request $request)
    {
        $reclamations = Reclamation::with([
                'partieReclamant.categorie',
                'typeReclamation',
                'statut',
                'actions' => fn($q) => $q->latest()->limit(1),
            ])
            ->when($request->statut,   fn($q, $v) => $q->whereHas('statut', fn($q) => $q->where('id', $v)))
            ->when($request->categorie, fn($q, $v) =>
                $q->whereHas('partieReclamant', fn($q) => $q->where('id_categorie_partie', $v))
            )
            ->when($request->type_reclamation, fn($q, $v) => $q->where('id_type_reclamation', $v))
            ->when($request->search, fn($q, $v) =>
                $q->where(fn($q) =>
                    $q->where('objet', 'like', "%{$v}%")
                      ->orWhere('numero_reclamation', 'like', "%{$v}%")
                      ->orWhereHas('partieReclamant', fn($q) => $q->where('nom_partie', 'like', "%{$v}%"))
                      ->orWhereHas('partieReclamant', fn($q) => $q->where('email', 'like', "%{$v}%"))
                      ->orWhereHas('partieContre', fn($q) => $q->where('nom_partie', 'like', "%{$v}%"))
                )
            )
            ->when($request->date_debut, fn($q, $v) => $q->where('date_reception', '>=', $v))
            ->when($request->date_fin,   fn($q, $v) => $q->where('date_reception', '<=', $v))
            ->when($request->periode, function ($q, $v) {
                return match($v) {
                    'ce_mois'    => $q->whereMonth('date_reception', now()->month),
                    'ce_trimestre' => $q->whereBetween('date_reception', [
                        now()->startOfQuarter(), now()->endOfQuarter()
                    ]),
                    'cette_annee' => $q->whereYear('date_reception', now()->year),
                    default => $q,
                };
            })
            ->sortable([
                'objet' => 'objet',
                'numero' => 'numero_reclamation',
                'date' => 'date_reception',
                'statut' => fn($q, $dir) => $q->orderBy(
                    StatutReclamation::select('statut_reclamation')
                        ->whereColumn('statut_reclamations.id', 'reclamations.id_statut_reclamation'),
                    $dir
                ),
                'type_reclamation' => fn($q, $dir) => $q->orderBy(
                    TypeReclamation::select('type_reclamation')
                        ->whereColumn('type_reclamations.id', 'reclamations.id_type_reclamation'),
                    $dir
                ),
                'reclamant' => fn($q, $dir) => $q->orderBy(
                    Partie::select('nom_partie')
                        ->whereColumn('parties.id', 'reclamations.id_partie_reclamant'),
                    $dir
                ),
                'type' => fn($q, $dir) => $q->orderBy(
                    CategoriePartie::select('categorie_partie')
                        ->join('parties', 'parties.id_categorie_partie', '=', 'categorie_parties.id')
                        ->whereColumn('parties.id', 'reclamations.id_partie_reclamant'),
                    $dir
                ),
            ], 'date', 'desc')
            ->paginate(15)
            ->withQueryString();

        // Stats groupées (1 seule requête)
        $statsStatuts = Reclamation::query()
            ->join('statut_reclamations', 'reclamations.id_statut_reclamation', '=', 'statut_reclamations.id')
            ->selectRaw('statut_reclamations.statut_reclamation, COUNT(*) as total')
            ->groupBy('statut_reclamations.statut_reclamation')
            ->pluck('total', 'statut_reclamation');

        $stats = [
            'total'      => Reclamation::count(),
            'en_cours'   => $statsStatuts->get('قيد المعالجة', 0),
            'cloturees'  => $statsStatuts->get('مغلقة', 0),
            'traitees'   => $statsStatuts->get('تمت المعالجة', 0),
            'ce_mois'    => Reclamation::whereMonth('date_reception', now()->month)->count(),
        ];

        $statuts        = StatutReclamation::orderBy('statut_reclamation')->get();
        $categories = CategoriePartie::orderBy('categorie_partie')->get();
        $typesReclamation = TypeReclamation::orderBy('type_reclamation')->get();

        return view('reclamations.index', compact(
            'reclamations', 'stats', 'statuts', 'categories', 'typesReclamation'
        ));
    }

    // ─────────────────────────────────────────
    // CREATE
    // ─────────────────────────────────────────
    public function create()
    {
        $categories       = CategoriePartie::orderBy('categorie_partie')->get();
        $statuts          = StatutReclamation::orderBy('statut_reclamation')->get();
        $typesReclamation = TypeReclamation::orderBy('type_reclamation')->get();
        $typesDocuments   = TypeDocument::orderBy('type_document')->get();

        return view('reclamations.create', $this->donneesLocalisation() + $this->donneesDossier() + compact(
            'categories', 'statuts', 'typesReclamation', 'typesDocuments'
        ));
    }

    // ─────────────────────────────────────────
    // STORE
    // ─────────────────────────────────────────
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            // Réclamation
            'objet'              => 'required|string|max:500',
            'numero_reclamation' => 'nullable|string|max:50',
            'id_type_reclamation'=> 'required|exists:type_reclamations,id',
            'date_reception'     => 'required|date',
            'details'            => 'nullable|string',

            'document'           => 'nullable|file|max:10240',
            'id_type_document'   => 'nullable|exists:type_documents,id',
        ] + $this->reglesParties($request) + $this->reglesLocalisation($request) + $this->reglesDossier($request),
          $this->messagesParties() + $this->messagesDossier() + $this->messagesLocalisation(),
          $this->attributsParties() + $this->attributsDossier() + $this->attributsLocalisation());

        DB::transaction(function () use ($validated, $request) {

            // المشتكي et الطرف الآخر : parties existantes, sinon créées avec les informations saisies
            $partieReclamant = $this->resoudrePartie($validated, 'reclamant');
            $partieContre    = $this->resoudrePartie($validated, 'contre');

            // Statut automatique = "قيد المعالجة" (En traitement)
            $statutId = StatutReclamation::where('statut_reclamation', 'قيد المعالجة')->first()?->id
                ?? StatutReclamation::where('statut_reclamation', 'Reçue')->first()?->id
                ?? StatutReclamation::first()?->id;

            $reclamation = Reclamation::create([
                'id_partie_reclamant'   => $partieReclamant?->id,
                'id_partie_contre'      => $partieContre?->id,
                'id_type_reclamation'   => $validated['id_type_reclamation'],
                'objet'                 => $validated['objet'],
                'date_reception'        => $validated['date_reception'],
                'id_statut_reclamation' => $statutId,
                'details'               => $validated['details'] ?? null,
                'id_province'           => $validated['id_province'] ?? null,
                'id_commune'            => $validated['id_commune'] ?? null,
            ] + $this->champsDossier($validated, $request, $partieReclamant, $partieContre));

            // Upload document joint (optionnel)
            if ($request->hasFile('document')) {
                $file = $request->file('document');

                $path = $file->storeAs(
                    "reclamations/{$reclamation->id}",
                    time() . '_' . $file->getClientOriginalName(),
                    'local'
                );

                $idTypeDoc = $validated['id_type_document']
                    ?? TypeDocument::where('type_document', 'وثيقة')->first()?->id
                    ?? TypeDocument::first()?->id; 


                $reclamation->documents()->create([
                    'titre_document'   => $file->getClientOriginalName(),
                    'date_depot'       => now()->toDateString(),
                    'fichier_path'     => $path,
                    'id_type_document' => $idTypeDoc,
                ]);
            }
        });

        return redirect()
            ->route('reclamations.index')
            ->with('success', 'تم تسجيل الشكاية بنجاح.');
    }

    // ─────────────────────────────────────────
    // SHOW
    // ─────────────────────────────────────────
    public function show(Reclamation $reclamation)
    {
        $reclamation->load([
            'partieReclamant.categorie', 'partieContre',
            'typeReclamation',
            'statut',
            'province.region',
            'commune',
            'degre', 'tribunal', 'typeAffaire', 'demandeur', 'defendeur',
            'actions' => fn($q) => $q->with(['typeAction', 'structure', 'createdBy'])->latest(),
            'documents.typeDocument',
            'jugements.juge', 'jugements.typeJugement',
        ]);

        $typesJugement = TypeJugement::orderBy('id')->get();
        // Une réclamation n'est pas liée à un tribunal : on propose tous les juges.
        $juges = Juge::with('tribunal:id,nom_tribunal')
            ->orderBy('nom_complet')
            ->get(['id', 'nom_complet', 'grade', 'id_tribunal']);

        $typesAction    = TypeAction::orderBy('type_action')->get();
        $structures = Structure::with(['typeStructure', 'enfants.enfants'])
                ->whereNull('id_parent')
                ->get();
        $statuts        = StatutReclamation::orderBy('statut_reclamation')->get();
        $typesDocuments = TypeDocument::all();

        return view('reclamations.show', compact(
            'reclamation', 'typesAction', 'structures', 'statuts', 'typesDocuments',
            'typesJugement', 'juges'
        ));
    }

    // ─────────────────────────────────────────
    // DOWNLOAD DOCUMENT
    // ─────────────────────────────────────────
    public function downloadDocument(Reclamation $reclamation, Document $document)
    {
        // Sécurité : le document doit bien appartenir à cette réclamation
        abort_unless($document->id_reclamation === $reclamation->id, 404);

        abort_unless(
            Storage::disk('local')->exists($document->fichier_path),
            404,
            'Fichier introuvable.'
        );

        return Storage::disk('local')->download(
            $document->fichier_path,
            $document->titre_document
        );
    }

    // ─────────────────────────────────────────
    // EDIT
    // ─────────────────────────────────────────
    public function edit(Reclamation $reclamation)
    {
        // Charger les relations nécessaires
        $reclamation->load([
            'partieReclamant.categorie', 'partieContre',
            'typeReclamation',
            'statut',
            'province',
            'actions' => fn($q) => $q->with(['typeAction', 'structure'])->orderByDesc('date_action')->orderByDesc('id'),
        ]);

        $categories = CategoriePartie::orderBy('categorie_partie')->get();

        $statuts = StatutReclamation::orderBy('statut_reclamation')->get();

        $typesReclamation = TypeReclamation::orderBy('type_reclamation')->get();

        // Pour la modification des actions (suivi)
        $typesAction      = TypeAction::orderBy('type_action')->get();
        $structuresAction = Structure::orderBy('nom')->get(['id', 'nom']);

        return view('reclamations.edit', $this->donneesLocalisation($reclamation) + $this->donneesDossier() + compact(
            'reclamation',
            'categories',
            'statuts',
            'typesReclamation',
            'typesAction',
            'structuresAction'
        ));
    }


    // ─────────────────────────────────────────
    // UPDATE
    // ─────────────────────────────────────────
    public function update(Request $request, Reclamation $reclamation): RedirectResponse
    {
        $validated = $request->validate([

            // Réclamation
            'objet'                 => 'required|string|max:500',
            'numero_reclamation'    => 'nullable|string|max:50',
            'id_type_reclamation'   => 'required|exists:type_reclamations,id',
            'date_reception'        => 'required|date',
            'details'               => 'nullable|string',
            'id_statut_reclamation' => 'required|exists:statut_reclamations,id',

        ] + $this->reglesParties($request) + $this->reglesLocalisation($request) + $this->reglesDossier($request),
          $this->messagesParties() + $this->messagesDossier() + $this->messagesLocalisation(),
          $this->attributsParties() + $this->attributsDossier() + $this->attributsLocalisation());


        DB::transaction(function () use ($validated, $reclamation, $request) {

            // Changement rapide de statut (fiche) : المشتكي / الطرف الآخر ne sont pas dans la requête → inchangés
            $parties = [];
            $partieReclamant = $reclamation->partieReclamant;
            $partieContre    = $reclamation->partieContre;
            if ($this->requeteContientParties($request)) {
                $partieReclamant = $this->resoudrePartie($validated, 'reclamant');
                $partieContre    = $this->resoudrePartie($validated, 'contre');
                $parties = [
                    'id_partie_reclamant' => $partieReclamant?->id,
                    'id_partie_contre'    => $partieContre?->id,
                ];
            }

            // Mise à jour de la réclamation
            $reclamation->update([

                'objet'                 => $validated['objet'],

                'id_type_reclamation'   => $validated['id_type_reclamation'],

                'date_reception'        => $validated['date_reception'],

                'details'               => $validated['details'] ?? null,

                'id_statut_reclamation' => $validated['id_statut_reclamation'],

                'id_province'           => $validated['id_province'] ?? null,

                'id_commune'            => $validated['id_commune'] ?? null,

            ] + $parties + $this->champsDossier($validated, $request, $partieReclamant, $partieContre, modification: true));


        });


        return redirect()

            ->route('reclamations.show', $reclamation)

            ->with('success', 'تم تحديث الشكاية بنجاح.');
    }

    // ─────────────────────────────────────────
    // DESTROY
    // ─────────────────────────────────────────
    public function destroy(Reclamation $reclamation): RedirectResponse
    {
        $objet = $reclamation->objet;
        $reclamation->delete(); // SoftDelete

        return redirect()
            ->route('reclamations.index')
            ->with('success', "تم حذف الشكاية « {$objet} » بنجاح.");
    }

    // ─────────────────────────────────────────
    // ADD ACTION (suivi)
    // ─────────────────────────────────────────
    public function addAction(Request $request, Reclamation $reclamation): RedirectResponse
    {
        $validated = $request->validate([
            'id_type_action'  => 'required|exists:type_actions,id',
            'date_action'     => 'required|date',
            'id_structure'    => 'nullable|exists:structures,id',
            'commentaire'     => 'nullable|string|max:2000',
            'reponse'         => 'nullable|string|max:5000',
            'document_action' => 'nullable|file|max:10240|mimes:pdf,doc,docx,xls,xlsx,jpg,jpeg,png',
        ]);

        DB::transaction(function () use ($validated, $request, $reclamation) {

            // Fusionner commentaire + réponse en un seul commentaire si les deux sont présents
            $commentaireFinal = $validated['commentaire'] ?? null;

            if (!empty($validated['reponse'])) {
                $reponseFormatee = "رد : " . $validated['reponse'];

                $commentaireFinal = $commentaireFinal
                    ? $commentaireFinal . "\n\n" . $reponseFormatee
                    : $reponseFormatee;
            }

            $action = ActionReclamation::create([
                'id_reclamation' => $reclamation->id,
                'id_type_action' => $validated['id_type_action'],
                'statut_action'  => 'تمت المعالجة',
                'date_action'    => $validated['date_action'],
                'id_structure'   => $validated['id_structure'] ?? null,
                'commentaire'    => $commentaireFinal,
                'created_by'     => Auth::id(),
            ]);

            // Document joint à l'action
            if ($request->hasFile('document_action')) {
                $file = $request->file('document_action');

                $path = $file->storeAs(
                    "reclamations/{$reclamation->id}/actions/{$action->id}",
                    time() . '_' . $file->getClientOriginalName(),
                    'local'
                );

                $idTypeDoc = \App\Models\TypeDocument::first()?->id;

                Document::create([
                    'id_reclamation'   => $reclamation->id,
                    'id_action'        => $action->id,
                    'titre_document'   => $file->getClientOriginalName(),
                    'date_depot'       => now()->toDateString(),
                    'fichier_path'     => $path,
                    'id_type_document' => $idTypeDoc,
                ]);
            }

            // Mise à jour automatique du statut → "تمت المعالجة"
            $statutTraite = StatutReclamation::where('statut_reclamation', 'تمت المعالجة')->first()
                ?? StatutReclamation::where('statut_reclamation', 'Clôturée')->first();

            if ($statutTraite) {
                $reclamation->update(['id_statut_reclamation' => $statutTraite->id]);
            }
        });

        return redirect()
            ->route('reclamations.show', $reclamation)
            ->with('success', 'تم تسجيل إجراء المتابعة بنجاح.');
    }

    // ─────────────────────────────────────────
    // UPDATE ACTION (modification d'un suivi depuis la page d'édition)
    // ─────────────────────────────────────────
    public function updateAction(Request $request, Reclamation $reclamation, ActionReclamation $action): RedirectResponse
    {
        abort_unless($action->id_reclamation === $reclamation->id, 404);

        $validated = $request->validate([
            'id_type_action' => 'required|exists:type_actions,id',
            'date_action'    => 'required|date',
            'id_structure'   => 'nullable|exists:structures,id',
            'commentaire'    => 'nullable|string|max:7000',
        ], [], [
            'id_type_action' => 'نوع الإجراء',
            'date_action'    => 'التاريخ',
            'id_structure'   => 'الهيكل',
            'commentaire'    => 'ملاحظات',
        ]);

        $action->update([
            'id_type_action' => $validated['id_type_action'],
            'date_action'    => $validated['date_action'],
            'id_structure'   => $validated['id_structure'] ?? null,
            'commentaire'    => $validated['commentaire'] ?? null,
        ]);

        return redirect()
            ->route('reclamations.edit', $reclamation)
            ->with('success', 'تم تعديل الإجراء بنجاح.');
    }

    // ─────────────────────────────────────────
    // CHANGER STATUT (AJAX-friendly)
    // ─────────────────────────────────────────
    public function changerStatut(Request $request, Reclamation $reclamation): RedirectResponse
    {
        $request->validate([
            'id_statut_reclamation' => 'required|exists:statut_reclamations,id',
        ]);

        $reclamation->update(['id_statut_reclamation' => $request->id_statut_reclamation]);

        return back()->with('success', 'تم تحديث حالة الشكاية بنجاح.');
    }

    // ─────────────────────────────────────────
    // PARTIES : المشتكي (المدعي) et المشتكى عليه (المدعى عليه) — table parties
    // ─────────────────────────────────────────

    /** Recherche AJAX d'une partie existante par nom ou identifiant (comme pour les dossiers). */
    public function rechercherParties(Request $request): \Illuminate\Http\JsonResponse
    {
        $q = trim((string) $request->get('q', ''));

        if (mb_strlen($q) < 2) {
            return response()->json([]);
        }

        return response()->json(
            Partie::where(fn ($query) => $query
                    ->where('identifiant_unique', 'like', "%{$q}%")
                    ->orWhere('nom_partie', 'like', "%{$q}%"))
                ->orderBy('nom_partie')
                ->limit(10)
                ->get(['id', 'identifiant_unique', 'nom_partie', 'type_personne', 'telephone', 'email', 'adresse', 'est_entraide', 'id_categorie_partie'])
        );
    }

    /** La requête contient-elle les champs المشتكي / الطرف الآخر ? (absents lors d'un changement rapide de statut) */
    private function requeteContientParties(Request $request): bool
    {
        return $request->hasAny([
            'id_partie_reclamant', 'nom_partie_reclamant', 'id_partie_contre', 'nom_partie_contre',
        ]);
    }

    private function reglesParties(Request $request): array
    {
        if ($this->estChangementStatutRapide($request)) {
            return [];
        }

        $judiciaire = TypeReclamation::idJudiciaire() !== null
            && (int) $request->input('id_type_reclamation') === (int) TypeReclamation::idJudiciaire();

        $regle = fn (string $suffixe, bool $obligatoire) => [
            "id_partie_{$suffixe}"      => ['nullable', 'integer', 'exists:parties,id'],
            "nom_partie_{$suffixe}"     => [$obligatoire ? "required_without:id_partie_{$suffixe}" : 'nullable', 'nullable', 'string', 'max:255'],
            "identifiant_{$suffixe}"    => ['nullable', 'string', 'max:255'],
            // فئة الطرف (شركة, مرفق عمومي…) : obligatoire pour un المشتكي nouveau
            "id_categorie_{$suffixe}"   => [$suffixe === 'reclamant' ? 'required_without:id_partie_reclamant' : 'nullable', 'nullable', 'exists:categorie_parties,id'],
            "type_personne_{$suffixe}"  => ['nullable', Rule::in(['ذاتي', 'اعتباري'])],
            "telephone_{$suffixe}"      => ['nullable', 'regex:/^(\+212|00212|0)(5|6|7)[0-9]{8}$/'],
            "email_{$suffixe}"          => ['nullable', 'email', 'max:255'],
            "adresse_{$suffixe}"        => ['nullable', 'string', 'max:500'],
        ];

        return $regle('reclamant', true) + $regle('contre', $judiciaire);
    }

    private function messagesParties(): array
    {
        return [
            'nom_partie_reclamant.required_without' => 'يرجى اختيار المشتكي أو إدخال اسمه.',
            'nom_partie_contre.required_without'    => 'يرجى اختيار المشتكى عليه أو إدخال اسمه.',
            'id_categorie_reclamant.required_without' => 'يرجى اختيار فئة المشتكي (نوع المشتكي).',
            'telephone_reclamant.regex'             => 'رقم هاتف المشتكي غير صالح.',
            'telephone_contre.regex'                => 'رقم هاتف المشتكى عليه غير صالح.',
            'email_reclamant.email'                 => 'البريد الإلكتروني للمشتكي غير صالح.',
            'email_contre.email'                    => 'البريد الإلكتروني للمشتكى عليه غير صالح.',
        ];
    }

    private function attributsParties(): array
    {
        return [
            'nom_partie_reclamant' => 'المشتكي',
            'nom_partie_contre'    => 'المشتكى عليه',
            'id_categorie_reclamant' => 'فئة المشتكي',
            'id_categorie_contre'    => 'فئة المشتكى عليه',
            'telephone_reclamant'  => 'هاتف المشتكي',
            'telephone_contre'     => 'هاتف المشتكى عليه',
            'email_reclamant'      => 'البريد الإلكتروني للمشتكي',
            'email_contre'         => 'البريد الإلكتروني للمشتكى عليه',
        ];
    }

    /**
     * Partie choisie dans la liste (id_partie_*) ; sinon celle qui porte déjà le nom saisi ;
     * sinon nouvelle Partie créée avec les informations saisies. Null si rien n'est renseigné.
     * $suffixe : 'reclamant' (المشتكي) ou 'contre' (الطرف الآخر).
     */
    private function resoudrePartie(array $validated, string $suffixe): ?Partie
    {
        if (! empty($validated["id_partie_{$suffixe}"])) {
            $partie = Partie::find($validated["id_partie_{$suffixe}"]);

            // Partie existante sans catégorie : celle choisie ici la complète (jamais d'écrasement)
            if ($partie && ! $partie->id_categorie_partie && ! empty($validated["id_categorie_{$suffixe}"])) {
                $partie->update(['id_categorie_partie' => $validated["id_categorie_{$suffixe}"]]);
            }

            return $partie;
        }

        $nom = trim(preg_replace('/\s+/u', ' ', (string) ($validated["nom_partie_{$suffixe}"] ?? '')));
        if ($nom === '') {
            return null;
        }

        $champs = [
            'nom_partie'    => $nom,
            'type_personne' => $validated["type_personne_{$suffixe}"] ?? 'ذاتي',
            'id_categorie_partie' => $validated["id_categorie_{$suffixe}"] ?? null,
            'telephone'     => $validated["telephone_{$suffixe}"] ?? null,
            'email'         => $validated["email_{$suffixe}"] ?? null,
            'adresse'       => $validated["adresse_{$suffixe}"] ?? null,
        ];

        // Comme pour un dossier : l'identifiant (CIN…) ne sert de clé de dédoublonnage que s'il est renseigné
        if (! empty($validated["identifiant_{$suffixe}"])) {
            return Partie::firstOrCreate(['identifiant_unique' => $validated["identifiant_{$suffixe}"]], $champs);
        }

        return Partie::create($champs + ['identifiant_unique' => null]);
    }

    // ─────────────────────────────────────────
    // DOSSIER : réclamations « شكايات مرتبطة بالمنازعات القضائية »
    // ─────────────────────────────────────────

    /** Listes du bloc « dossier » (درجة التقاضي، المحكمة، الشعبة) + parties + institution. */
    private function donneesDossier(): array
    {
        return [
            'idTypeJudiciaire' => TypeReclamation::idJudiciaire(),
            'degres'           => DegreeJuridiction::orderBy('ordre')->get(['id', 'degre_juridiction']),
            'tribunaux'        => Tribunal::orderBy('nom_tribunal')->get(['id', 'nom_tribunal', 'id_degre']),
            'typesAffaire'     => TypeAffaire::orderBy('affaire')->get(['id', 'affaire']),
            // L'institution (partie est_entraide = true) : généralement le المشتكي
            'institution'      => Partie::where('est_entraide', true)->first(['id', 'nom_partie']),
        ];
    }

    /**
     * Règles de validation du bloc « dossier ».
     *
     *  - type judiciaire : درجة التقاضي، المحكمة et الشعبة sont obligatoires ;
     *    المشتكي (المدعي) et المشتكى عليه (المدعى عليه) sont les 2 parties de la réclamation ;
     *  - autres types : tous les champs sont ignorés (remis à null par champsDossier()) ;
     *  - cohérence : la محكمة doit appartenir à la درجة choisie.
     */
    private function reglesDossier(Request $request): array
    {
        $judiciaire = ! $this->estChangementStatutRapide($request)
            && TypeReclamation::idJudiciaire() !== null
            && (int) $request->input('id_type_reclamation') === (int) TypeReclamation::idJudiciaire();

        $obligatoire = $judiciaire ? 'required' : 'nullable';

        // La محكمة doit être de la درجة choisie (les tribunaux sans degré restent acceptés,
        // comme dans le filtre JS de _dossier_fields.blade.php)
        $regleTribunal = [$obligatoire, 'integer'];
        $regleTribunal[] = $request->filled('id_degre')
            ? Rule::exists('tribunaux', 'id')->where(
                fn ($q) => $q->where('id_degre', $request->input('id_degre'))->orWhereNull('id_degre')
            )
            : 'exists:tribunaux,id';

        return [
            'id_degre'        => [$obligatoire, 'integer', 'exists:degre_juridictions,id'],
            'id_tribunal'     => $regleTribunal,
            'id_type_affaire' => [$obligatoire, 'integer', 'exists:type_affaires,id'],
        ];
    }

    /** رسائل التحقق الخاصة بحقول الملف (باللغة العربية). */
    private function messagesDossier(): array
    {
        return [
            'id_degre.required'        => 'يرجى اختيار درجة التقاضي.',
            'id_degre.exists'          => 'درجة التقاضي المحددة غير موجودة.',
            'id_tribunal.required'     => 'يرجى اختيار المحكمة.',
            'id_tribunal.exists'       => 'المحكمة المحددة غير موجودة أو لا تنتمي إلى درجة التقاضي المختارة.',
            'id_type_affaire.required' => 'يرجى اختيار نوع القضية (الشعبة).',
            'id_type_affaire.exists'   => 'نوع القضية المحدد غير موجود.',
        ];
    }

    /** أسماء حقول الملف (باللغة العربية) في رسائل الخطأ. */
    private function attributsDossier(): array
    {
        return [
            'id_degre'        => 'درجة التقاضي',
            'id_tribunal'     => 'المحكمة',
            'id_type_affaire' => 'نوع القضية',
        ];
    }

    /**
     * Valeurs des champs « dossier » à enregistrer avec la réclamation.
     *
     *  - type ≠ judiciaire : tous remis à null (la réclamation n'est pas un dossier) ;
     *  - type judiciaire   : valeurs saisies ; المدعي = المشتكي, المدعى عليه = المشتكى عليه ;
     *  - modification sans aucun de ces champs dans la requête (ex. changement rapide
     *    de statut depuis la fiche) : rien n'est modifié.
     */
    private function champsDossier(array $validated, Request $request, ?Partie $reclamant, ?Partie $contre, bool $modification = false): array
    {
        $cles = ['id_degre', 'id_tribunal', 'id_type_affaire', 'id_demandeur', 'id_defendeur', 'numero_reclamation'];
        $clesRequete = ['id_degre', 'id_tribunal', 'id_type_affaire'];

        $estJudiciaire = (int) $validated['id_type_reclamation'] === TypeReclamation::idJudiciaire();

        if (! $estJudiciaire) {
            return array_fill_keys($cles, null);
        }

        if ($modification && ! $request->hasAny($clesRequete)) {
            return [];
        }

        return [
            'id_degre'        => $validated['id_degre'] ?? null,
            'id_tribunal'     => $validated['id_tribunal'] ?? null,
            'id_type_affaire' => $validated['id_type_affaire'] ?? null,
            'numero_reclamation' => $validated['numero_reclamation'] ?? null,
            // المشتكي = المدعي ; المشتكى عليه = المدعى عليه
            'id_demandeur'    => $reclamant?->id,
            'id_defendeur'    => $contre?->id,
        ];
    }

    // ─────────────────────────────────────────
    // LOCALISATION : الجهة > الإقليم / العمالة > الجماعة
    // ─────────────────────────────────────────

    /**
     * Données de la cascade Région > Province > Commune.
     * Pré-remplies côté serveur à l'édition, ou au retour d'une erreur de validation.
     * Seuls id_province / id_commune sont stockés : la région se déduit de la province.
     */
    private function donneesLocalisation(?Reclamation $reclamation = null): array
    {
        $idProvince = old('id_province', $reclamation?->id_province);
        $idCommune  = old('id_commune', $reclamation?->id_commune);
        $idRegion   = old('id_region', $reclamation?->province?->id_region);

        if (! $idRegion && $idProvince) {
            $idRegion = Province::whereKey($idProvince)->value('id_region');
        }

        return [
            'regions'       => Region::orderBy('region')->get(),
            'provinces'     => $idRegion
                ? Province::where('id_region', $idRegion)->orderBy('province')->get(['id', 'province'])
                : collect(),
            'communes'      => $idProvince
                ? Commune::where('id_province', $idProvince)->orderBy('commune')->get(['id', 'commune'])
                : collect(),
            'idRegion'      => $idRegion,
            'idProvinceSel' => $idProvince,
            'idCommuneSel'  => $idCommune,
        ];
    }

    /**
     * Le formulaire « تغيير الحالة » de la fiche (show.blade.php) repasse par update()
     * sans les champs du dossier : les champs obligatoires ne sont pas exigés dans ce cas,
     * pour ne pas bloquer le changement de statut des anciennes réclamations.
     */
    private function estChangementStatutRapide(Request $request): bool
    {
        return $request->boolean('statut_rapide');
    }

    /**
     * Règles de validation de la localisation, avec cohérence entre les niveaux :
     * الجهة، الإقليم et الجماعة sont obligatoires (sauf changement rapide de statut).
     * La جماعة n'est exigée que si l'إقليم choisi en possède (sinon la liste reste vide).
     */
    private function reglesLocalisation(Request $request): array
    {
        $rapide = $this->estChangementStatutRapide($request);

        $communeObligatoire = ! $rapide && $request->filled('id_province')
            && Commune::where('id_province', $request->input('id_province'))->exists();

        return [
            'id_region' => [$rapide ? 'nullable' : 'required', 'exists:regions,id'],

            // L'إقليم doit appartenir à la جهة choisie (si elle est renseignée)
            'id_province' => [
                $rapide ? 'nullable' : 'required',
                $request->filled('id_region')
                    ? Rule::exists('provinces', 'id')->where('id_region', $request->input('id_region'))
                    : 'exists:provinces,id',
            ],

            // La جماعة doit appartenir à l'إقليم choisi
            'id_commune' => [
                $communeObligatoire ? 'required' : 'nullable',
                Rule::exists('communes', 'id')->where('id_province', $request->input('id_province')),
            ],
        ];
    }

    private function messagesLocalisation(): array
    {
        return [
            'id_region.required'   => 'يرجى اختيار الجهة.',
            'id_region.exists'     => 'الجهة المحددة غير موجودة.',
            'id_province.required' => 'يرجى اختيار الإقليم / العمالة.',
            'id_province.exists'   => 'الإقليم المحدد غير موجود أو لا ينتمي إلى الجهة المختارة.',
            'id_commune.required'  => 'يرجى اختيار الجماعة الترابية.',
            'id_commune.exists'    => 'الجماعة المحددة غير موجودة أو لا تنتمي إلى الإقليم المختار.',
        ];
    }

    private function attributsLocalisation(): array
    {
        return [
            'id_region'   => 'الجهة',
            'id_province' => 'الإقليم / العمالة',
            'id_commune'  => 'الجماعة الترابية',
        ];
    }
}