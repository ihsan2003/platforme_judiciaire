<?php
// app/Http/Controllers/PartieController.php

namespace App\Http\Controllers;

use App\Models\Partie;
use App\Models\TypePartie;
use App\Models\Avocat;
use App\Http\Requests\Parties\StorePartieRequest;
use App\Http\Requests\Parties\UpdatePartieRequest;
use App\Models\DossierJudiciaire;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

class PartieController extends Controller
{
    /**
     * Sécuriser toutes les routes avec le middleware auth
     * et autoriser les actions via Policy
     */
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('role:admin')->only('destroy');
    }

    // =========================================================
    // INDEX — Liste des parties avec recherche et pagination
    // =========================================================
    public function index(Request $request)
    {
        // withCount évite une requête COUNT par ligne dans la vue (N+1)
        $query = Partie::query()->withCount([
            'dossiers',
            'avertissementsDemandeur',
            'avertissementsDefendeur',
        ]);

        // Recherche dynamique
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('nom_partie', 'like', "%{$search}%")
                  ->orWhere('identifiant_unique', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('telephone', 'like', "%{$search}%");
            });
        }

        // Filtre par type de personne
        if ($request->filled('type_personne')) {
            $query->where('type_personne', $request->type_personne);
        }

        // Pagination : 15 résultats par page, on garde les filtres dans les liens
        $parties = $query
                ->sortable([
                    'id' => 'id',
                    'nom' => 'nom_partie',
                    'identifiant' => 'identifiant_unique',
                    'type' => 'type_personne',
                    'telephone' => 'telephone',
                    'email' => 'email',
                ], 'id', 'desc')
                ->paginate(15)
                ->withQueryString();

        return view('parties.index', compact('parties'));
    }

    // =========================================================
    // CREATE — Formulaire de création
    // =========================================================
    public function create()
    {
        // On passe les données nécessaires au formulaire
        $typesPartie = TypePartie::orderBy('type_partie')->get();
        $categories  = \App\Models\CategoriePartie::orderBy('categorie_partie')->get();

        return view('parties.create', compact('typesPartie', 'categories'));
    }

    // =========================================================
    // STORE — Validation + Enregistrement
    // =========================================================
    public function store(StorePartieRequest $request)
    {
        // La validation est dans StorePartieRequest (voir section 4)
        // $request->validated() retourne uniquement les champs validés
        $partie = Partie::create($request->validated());

        return redirect()
            ->route('parties.show', $partie)
            ->with('success', 'تم إنشاء الجهة بنجاح.');
    }

    // =========================================================
    // SHOW — Détail d'une partie (Route Model Binding)
    // =========================================================
    public function show(Request $request, Partie $partie)
    {
        // Eager loading pour éviter le problème N+1
        $partie->load([
            'documents',
            'jugements',
            'dossierParties.typePartie',
            'dossierParties.dossierTribunal.degre',
            'dossierParties.affectations.avocat',
            'dossierParties.affectations.degre',
            'avertissementsDemandeur.typeAffaire',
            'avertissementsDemandeur.tribunal',
            'avertissementsDemandeur.statut',
            'avertissementsDemandeur.defendeur',
            'avertissementsDefendeur.typeAffaire',
            'avertissementsDefendeur.tribunal',
            'avertissementsDefendeur.statut',
            'avertissementsDefendeur.demandeur',
        ]);

        // Avocats de la partie, dossier par dossier
        $affectationsParDossier = $partie->dossierParties
            ->groupBy('id_dossier')
            ->map(fn($g) => $g->flatMap->affectations);

        // Rôles de la partie par dossier (ils peuvent changer d'une instance à l'autre)
        $rolesParDossier = $partie->dossierParties->groupBy('id_dossier');

        // Dossiers liés : une ligne par dossier (et non par rôle), paginés
        $dossiers = DossierJudiciaire::whereIn('id', $partie->dossierParties->pluck('id_dossier')->unique())
            ->with(['typeAffaire', 'statutDossier'])
            ->orderByDesc('id')
            ->paginate(10, ['*'], 'dossiers_page')
            ->withQueryString();

        // Avertissements où la partie est demandeur ou défendeur (collection → pagination manuelle)
        $tousAvertissements = $partie->tousAvertissements();
        $pageAv = LengthAwarePaginator::resolveCurrentPage('avertissements_page');
        $avertissements = (new LengthAwarePaginator(
            $tousAvertissements->forPage($pageAv, 10)->values(),
            $tousAvertissements->count(),
            10,
            $pageAv,
            ['path' => $request->url(), 'pageName' => 'avertissements_page']
        ))->withQueryString();

        return view('parties.show', compact(
            'partie', 'affectationsParDossier', 'rolesParDossier', 'dossiers', 'avertissements'
        ));
    }

    // =========================================================
    // EDIT — Formulaire de modification
    // =========================================================
    public function edit(Partie $partie)
    {
        $typesPartie = TypePartie::orderBy('type_partie')->get();

        // Compteurs pour le résumé latéral (dossiers + avertissements)
        $partie->loadCount([
            'dossiers',
            'avertissementsDemandeur',
            'avertissementsDefendeur',
        ]);

        $categories = \App\Models\CategoriePartie::orderBy('categorie_partie')->get();

        return view('parties.edit', compact('partie', 'typesPartie', 'categories'));
    }

    // =========================================================
    // UPDATE — Validation + Mise à jour
    // =========================================================
    public function update(UpdatePartieRequest $request, Partie $partie)
    {
        $partie->update($request->validated());

        return redirect()
            ->route('parties.show', $partie)
            ->with('success', 'تم تعديل الجهة بنجاح.');
    }

    // =========================================================
    // DESTROY — Suppression (soft delete car SoftDeletes est actif)
    // =========================================================
    public function destroy(Partie $partie)
    {
        $partie->delete(); // Soft delete — l'enregistrement reste en BDD

        return redirect()
            ->route('parties.index')
            ->with('success', 'تم حذف الجهة بنجاح.');
    }
}