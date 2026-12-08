<?php

namespace App\Console\Commands;

use App\Models\Reclamation;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Corrige les réclamations DÉJÀ importées avec l'ancienne convention
 * (réclamant = المدعى عليه, contre = المدعي) pour la nouvelle :
 *   المشتكي (id_partie_reclamant)    = المدعي      (id_demandeur)
 *   المشتكى عليه (id_partie_contre)  = المدعى عليه (id_defendeur)
 *
 * Aucune donnée n'est supprimée : seuls les deux pointeurs de la réclamation sont ré-alignés.
 * La فئة (categorie_parties) appartient à la partie : elle reste attachée à la même personne
 * (celle qui avait été posée à l'import sur l'ancien « réclamant », désormais المشتكى عليه).
 *
 * Sont traitées uniquement les réclamations judiciaires dont id_demandeur ET id_defendeur sont renseignés
 * et dont les pointeurs ne correspondent pas encore. Les autres sont laissées telles quelles.
 *
 *   php artisan reclamations:corriger-parties --dry-run     (liste ce qui serait modifié)
 *   php artisan reclamations:corriger-parties               (applique, dans une transaction)
 */
class CorrigerPartiesReclamations extends Command
{
    protected $signature = 'reclamations:corriger-parties
        {--dry-run : Affiche les corrections sans rien modifier}
        {--ids=* : Limiter à certaines réclamations (id)}';

    protected $description = 'Réaligne المشتكي / المشتكى عليه des réclamations importées sur المدعي / المدعى عليه (sans perte de données)';

    public function handle(): int
    {
        $base = Reclamation::query()
            ->whereNotNull('id_demandeur')
            ->whereNotNull('id_defendeur')
            ->when($this->option('ids'), fn ($q, $ids) => $q->whereIn('id', $ids));

        $candidates = $base->clone()
            ->where(fn ($q) => $q
                ->whereColumn('id_partie_reclamant', '!=', 'id_demandeur')
                ->orWhereColumn('id_partie_contre', '!=', 'id_defendeur')
                ->orWhereNull('id_partie_reclamant')
                ->orWhereNull('id_partie_contre'))
            ->get(['id', 'objet', 'id_partie_reclamant', 'id_partie_contre', 'id_demandeur', 'id_defendeur']);

        $total = (clone $base)->count();
        $this->info("{$total} réclamation(s) avec demandeur et défendeur ; {$candidates->count()} à corriger.");

        if ($candidates->isEmpty()) {
            return self::SUCCESS;
        }

        foreach ($candidates->take(10) as $r) {
            $this->line("  #{$r->id} : reclamant {$r->id_partie_reclamant}→{$r->id_demandeur} | contre {$r->id_partie_contre}→{$r->id_defendeur}");
        }
        if ($candidates->count() > 10) {
            $this->line('  …');
        }

        if ($this->option('dry-run')) {
            $this->warn('Simulation : rien n\'a été modifié.');
            return self::SUCCESS;
        }

        DB::transaction(function () use ($candidates) {
            foreach ($candidates as $r) {
                // update() de requête : pas d'événements du modèle (historique de statut inchangé)
                Reclamation::whereKey($r->id)->update([
                    'id_partie_reclamant' => $r->id_demandeur,
                    'id_partie_contre'    => $r->id_defendeur,
                ]);
            }
        });

        $this->info("{$candidates->count()} réclamation(s) corrigée(s).");
        return self::SUCCESS;
    }
}
