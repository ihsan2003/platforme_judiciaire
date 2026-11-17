<?php
// app/Models/DossierPartie.php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class DossierPartie extends Model
{
    use HasFactory, LogsActivity;

    protected $table = 'dossier_parties';
    
    protected $fillable = [
        'id_dossier',
        'id_dossier_tribunal',
        'id_partie',
        'id_type_partie',
        'date_entree'
    ];

    protected $casts = [
        'date_entree' => 'date'
    ];

    public function dossier()
    {
        return $this->belongsTo(DossierJudiciaire::class, 'id_dossier');
    }

    /** Instance (tribunal / degré) pour laquelle ce rôle vaut ; null = toutes les instances. */
    public function dossierTribunal()
    {
        return $this->belongsTo(DossierTribunal::class, 'id_dossier_tribunal');
    }

    /**
     * Rôles à retenir pour UNE instance : les lignes propres à l'instance, complétées par
     * les lignes générales (id_dossier_tribunal null) des parties qui n'ont pas de ligne
     * propre. Une ligne par partie (celle de l'instance l'emporte).
     *
     * @param  \Illuminate\Support\Collection<int, DossierPartie>  $lignes
     */
    public static function pourInstance($lignes, ?int $idInstance)
    {
        return $lignes
            ->filter(fn ($dp) => $dp->id_dossier_tribunal === null
                || (int) $dp->id_dossier_tribunal === (int) $idInstance)
            ->sortBy(fn ($dp) => $dp->id_dossier_tribunal === null ? 1 : 0)
            ->unique('id_partie')
            ->values();
    }

    public function partie()
    {
        return $this->belongsTo(Partie::class, 'id_partie');
    }

    /**
     * Avocats de la partie dans CE dossier (un ou plusieurs, éventuellement
     * par degré de juridiction : 1ère instance, appel, cassation...).
     */
    public function affectations()
    {
        return $this->hasMany(DossierPartieAvocat::class, 'id_dossier_partie')
                    ->orderByRaw('id_degre IS NOT NULL')
                    ->orderBy('id_degre')
                    ->orderBy('date_debut');
    }

    public function typePartie()
    {
        return $this->belongsTo(TypePartie::class, 'id_type_partie');
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly([
                'id_dossier',
                'id_dossier_tribunal',
                'id_partie',
                'id_type_partie',
                'date_entree',
            ])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('dossierParties'); 
    }

}