<?php
// app/Models/CategoriePartie.php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Catégorie d'une partie (شركة, مقاولة, مرفق عمومي, مستخدم, مرتفق, جمعية…).
 * Ancienne table « type_reclamants » : le type n'est plus propre au réclamant mais à la partie.
 */
class CategoriePartie extends Model
{
    use HasFactory;

    protected $table = 'categorie_parties';

    protected $fillable = ['categorie_partie'];

    public function parties()
    {
        return $this->hasMany(Partie::class, 'id_categorie_partie');
    }
}
