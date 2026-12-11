<?php

namespace App\Http\Controllers;

use App\Models\Enfant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Liste des patients du médecin.
 *
 * Le médecin ajoute un enfant à sa liste avec le code donné par le parent,
 * puis consulte ses patients sans ressaisir le code. Il peut aussi retirer un patient.
 */
class PatientController extends Controller
{
    /** Refuse l'accès (erreur 403) à tout utilisateur qui n'est pas médecin. */
    private function reserverAuMedecin(): void
    {
        abort_unless(Auth::user()->role === 'medecin', 403, 'Réservé au médecin.');
    }

    /** Ajoute un enfant à la liste du médecin à partir de son code. */
    public function store(Request $request)
    {
        $this->reserverAuMedecin();

        $request->validate(['code' => 'required|string|max:12'], ['required' => 'Saisissez le code de l\'enfant.']);

        // On accepte « cv-7k3m9p » ou « CV 7K3M9P » : majuscules, sans espace
        $code = strtoupper(str_replace(' ', '', $request->input('code')));
        $enfant = Enfant::where('code', $code)->first();

        if (!$enfant) {
            return back()->withErrors(['code' => 'Aucun enfant ne correspond à ce code.'])->withInput();
        }

        // syncWithoutDetaching : ajoute le lien sans créer de doublon si l'enfant est déjà dans la liste
        $enfant->medecins()->syncWithoutDetaching([Auth::id()]);

        return redirect()->route('enfants.show', $enfant)->with('succes', $enfant->nom . ' est ajouté(e) à vos patients.');
    }

    /** Retire un enfant de la liste du médecin (le carnet n'est pas supprimé). */
    public function destroy(Enfant $enfant)
    {
        $this->reserverAuMedecin();
        $enfant->medecins()->detach(Auth::id());

        return redirect()->route('enfants.index')->with('succes', $enfant->nom . ' est retiré(e) de vos patients.');
    }
}
