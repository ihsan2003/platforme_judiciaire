<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

/**
 * Oblige tous les utilisateurs (ou une sélection) à changer leur mot de passe à leur prochaine requête :
 * ils sont redirigés vers la page de changement, puis doivent se reconnecter.
 * Aucun mot de passe n'est modifié ni supprimé.
 *
 *   php artisan users:forcer-changement-mot-de-passe --dry-run
 *   php artisan users:forcer-changement-mot-de-passe
 *   php artisan users:forcer-changement-mot-de-passe --sauf=admin@exemple.ma
 */
class ForcerChangementMotDePasse extends Command
{
    protected $signature = 'users:forcer-changement-mot-de-passe
        {--sauf=* : Adresses e-mail à exclure}
        {--dry-run : Affiche le nombre de comptes concernés sans rien modifier}
        {--force : Ne pas demander de confirmation}';

    protected $description = 'Force tous les utilisateurs à changer leur mot de passe à la prochaine connexion';

    public function handle(): int
    {
        $query = User::query()
            ->where('must_change_password', false)
            ->when($this->option('sauf'), fn ($q, $emails) => $q->whereNotIn('email', $emails));

        $total = User::count();
        $concernes = $query->count();
        $this->info("{$concernes} compte(s) sur {$total} seront obligés de changer leur mot de passe.");

        if ($concernes === 0 || $this->option('dry-run')) {
            if ($this->option('dry-run')) {
                $this->warn('Simulation : rien n\'a été modifié.');
            }
            return self::SUCCESS;
        }

        if (! $this->option('force') && ! $this->confirm('Confirmer ?', false)) {
            $this->warn('Annulé.');
            return self::SUCCESS;
        }

        // update() de requête : pas d'événements du modèle, mots de passe intacts
        $query->update(['must_change_password' => true]);

        $this->info('Terminé. Chaque utilisateur sera redirigé vers la page de changement à sa prochaine requête, puis devra se reconnecter.');
        return self::SUCCESS;
    }
}
