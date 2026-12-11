<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Vaccin du calendrier de référence (table « vaccins »).
 * Exemple : BCG à 0 mois, rougeole-rubéole dose 1 à 12 mois.
 */
class Vaccin extends Model
{
    // Colonnes autorisées en écriture de masse (protection contre l'injection de champs)
    protected $fillable = ['nom', 'age_mois'];
}
