<?php

namespace App\Http\Controllers;

use App\Models\Enfant;
use App\Models\Vaccination;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Gestion des vaccinations (CRUD), réservée à l'infirmier qui réalise les vaccins.
 *
 * Contrôles effectués à chaque requête :
 *  - le rôle « infirmier » est vérifié côté serveur (pas seulement masqué dans l'interface) ;
 *  - la date ne peut être ni dans le futur, ni antérieure à la naissance de l'enfant.
 */
class VaccinationController extends Controller
{
    /** Messages d'erreur de validation en français. */
    private array $messages = [
        'required' => 'Ce champ est obligatoire.',
        'date' => 'Date invalide.',
        'before_or_equal' => 'La date ne peut pas être dans le futur.',
        'after_or_equal' => 'La date précède la naissance de l\'enfant.',
        'lot.max' => 'Le numéro de lot est trop long.',
    ];

    /** Refuse l'accès (erreur 403) à tout utilisateur qui n'est pas infirmier. */
    private function reserverALInfirmier(): void
    {
        abort_unless(Auth::user()->role === 'infirmier', 403, 'Réservé à l\'infirmier.');
    }

    /** CREATE : enregistre une vaccination pour un enfant. */
    public function store(Request $request, Enfant $enfant)
    {
        $this->reserverALInfirmier();

        $d = $request->validate([
            'vaccin_id' => 'required|exists:vaccins,id', // le vaccin doit exister en base
            'date_vaccination' => 'required|date|before_or_equal:today|after_or_equal:' . $enfant->date_naissance->toDateString(),
            'lot' => 'nullable|string|max:30',
        ], $this->messages);

        // updateOrCreate évite les doublons (un vaccin ne s'enregistre qu'une fois par enfant)
        Vaccination::updateOrCreate(
            ['enfant_id' => $enfant->id, 'vaccin_id' => $d['vaccin_id']],
            ['date_vaccination' => $d['date_vaccination'], 'lot' => $d['lot'] ?? null, 'user_id' => Auth::id()]
        );

        return redirect()->route('enfants.show', $enfant)->with('succes', 'Vaccination enregistrée.');
    }

    /** UPDATE : modifie la date ou le lot d'une vaccination. */
    public function update(Request $request, Vaccination $vaccination)
    {
        $this->reserverALInfirmier();
        $enfant = $vaccination->enfant;

        $d = $request->validate([
            'date_vaccination' => 'required|date|before_or_equal:today|after_or_equal:' . $enfant->date_naissance->toDateString(),
            'lot' => 'nullable|string|max:30',
        ], $this->messages);

        $vaccination->update($d + ['user_id' => Auth::id()]);

        return redirect()->route('enfants.show', $enfant)->with('succes', 'Vaccination modifiée.');
    }

    /** DELETE : supprime une vaccination. */
    public function destroy(Vaccination $vaccination)
    {
        $this->reserverALInfirmier();
        $enfant = $vaccination->enfant;
        $vaccination->delete();

        return redirect()->route('enfants.show', $enfant)->with('succes', 'Vaccination supprimée.');
    }
}
