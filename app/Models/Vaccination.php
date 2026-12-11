<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Vaccination réalisée (table « vaccinations ») :
 * un vaccin administré à un enfant, à une date, avec un numéro de lot, par un infirmier.
 */
class Vaccination extends Model
{
    protected $fillable = ['enfant_id', 'vaccin_id', 'user_id', 'date_vaccination', 'lot'];

    // La colonne est convertie automatiquement en objet date (Carbon)
    protected $casts = ['date_vaccination' => 'date'];

    /** L'enfant vacciné (relation N-1). */
    public function enfant()
    {
        return $this->belongsTo(Enfant::class);
    }

    /** Le vaccin administré (relation N-1). */
    public function vaccin()
    {
        return $this->belongsTo(Vaccin::class);
    }
}
