<?php

namespace App\Http\Controllers;

use App\Models\Enfant;
use App\Models\Vaccin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Gestion des enfants (CRUD), recherche par code et affichage du carnet.
 *
 * Règles d'accès :
 *  - le parent voit, ajoute, modifie et supprime uniquement SES enfants ;
 *  - le code de l'enfant est créé quand le parent ajoute l'enfant ;
 *  - l'infirmier ouvre un carnet avec ce code et enregistre les vaccinations
 *    (voir VaccinationController) ;
 *  - le médecin ajoute l'enfant à sa liste de patients avec ce code (voir PatientController),
 *    puis consulte les carnets de ses patients sans code, en lecture seule ;
 *  - ni l'infirmier ni le médecin ne modifient les enfants.
 */
class EnfantController extends Controller
{
    /** Messages d'erreur de validation en français. */
    private array $messages = [
        'required' => 'Ce champ est obligatoire.',
        'nom.min' => 'Le nom doit contenir au moins 2 caractères.',
        'date' => 'Date invalide.',
        'before_or_equal' => 'La date de naissance ne peut pas être dans le futur.',
    ];

    /**
     * Contrôle d'accès en lecture : un parent ne peut ouvrir que le carnet de ses enfants.
     * L'infirmier peut ouvrir tout carnet dont il a le code.
     * Le médecin ne peut ouvrir que le carnet d'un enfant de sa liste de patients.
     * Sinon, erreur 403 (accès refusé).
     */
    private function autoriserLecture(Enfant $enfant): void
    {
        $role = Auth::user()->role;

        if ($role === 'parent' && $enfant->user_id !== Auth::id()) {
            abort(403, 'Accès refusé.');
        }

        if ($role === 'medecin' && !$enfant->medecins()->where('users.id', Auth::id())->exists()) {
            abort(403, 'Cet enfant ne fait pas partie de vos patients. Ajoutez-le avec son code.');
        }
    }

    /** Contrôle d'accès en écriture : réservé au parent propriétaire de l'enfant. */
    private function autoriserParent(Enfant $enfant): void
    {
        abort_unless(Auth::user()->role === 'parent' && $enfant->user_id === Auth::id(), 403, 'Accès refusé.');
    }

    /**
     * Page d'accueil après connexion.
     *  - parent : tableau de bord de ses enfants ;
     *  - médecin : tableau de bord de ses patients (même page, avec l'ajout par code) ;
     *  - infirmier : page de recherche par code.
     */
    public function index()
    {
        $role = Auth::user()->role;

        if ($role === 'infirmier') {
            // Derniers carnets ouverts pendant cette session (mémorisés dans rechercher())
            $recents = Enfant::whereIn('code', session('recents', []))->get()
                ->sortBy(fn ($e) => array_search($e->code, session('recents', [])));

            return view('enfants.recherche', compact('recents'));
        }

        // Le parent charge ses enfants ; le médecin charge ses patients
        $requete = $role === 'parent'
            ? Enfant::where('user_id', Auth::id())
            : Enfant::whereHas('medecins', fn ($q) => $q->where('users.id', Auth::id()));

        $lignes = $requete->orderBy('nom')->get()->map(fn ($e) => [
            'enfant' => $e,
            'carnet' => $e->carnet(),
        ]);

        // Statistiques du tableau de bord
        $total = Vaccin::count();
        $retards = $lignes->sum(fn ($l) => $l['carnet']->where('statut', 'retard')->count());
        $venir = $lignes->sum(fn ($l) => $l['carnet']->where('statut', 'venir')->count());
        $faites = $lignes->sum(fn ($l) => $l['carnet']->where('statut', 'fait')->count());
        $couverture = ($lignes->count() && $total) ? round(100 * $faites / ($lignes->count() * $total)) : 0;

        return view('enfants.index', compact('lignes', 'total', 'retards', 'venir', 'faites', 'couverture'));
    }

    /** Recherche d'un enfant par son code, puis ouverture de son carnet (infirmier). */
    public function rechercher(Request $request)
    {
        abort_unless(Auth::user()->role === 'infirmier', 403, 'Réservé à l\'infirmier.');

        $request->validate(['code' => 'required|string|max:12'], ['required' => 'Saisissez le code de l\'enfant.']);

        // On accepte « cv-7k3m9p » ou « CV 7K3M9P » : majuscules, sans espace
        $code = strtoupper(str_replace(' ', '', $request->input('code')));
        $enfant = Enfant::where('code', $code)->first();

        if (!$enfant) {
            return back()->withErrors(['code' => 'Aucun enfant ne correspond à ce code.'])->withInput();
        }

        // Garde les 5 derniers codes ouverts, le plus récent en premier
        $recents = collect(session('recents', []))->reject(fn ($c) => $c === $code)->prepend($code)->take(5)->values()->all();
        session(['recents' => $recents]);

        return redirect()->route('enfants.show', $enfant);
    }

    /** Affiche le formulaire d'ajout (réservé au parent). */
    public function create()
    {
        abort_unless(Auth::user()->role === 'parent', 403, 'Réservé aux parents.');
        return view('enfants.form', ['enfant' => new Enfant()]);
    }

    /** CREATE : enregistre un nouvel enfant. Son code est créé automatiquement (voir Enfant::booted). */
    public function store(Request $request)
    {
        abort_unless(Auth::user()->role === 'parent', 403, 'Réservé aux parents.');

        // Validation des entrées (date de naissance dans le passé uniquement)
        $d = $request->validate([
            'nom' => 'required|string|min:2|max:60',
            'date_naissance' => 'required|date|before_or_equal:today',
        ], $this->messages);

        // user_id vient de la session, jamais du formulaire (impossible à falsifier)
        $enfant = Enfant::create($d + ['user_id' => Auth::id()]);

        return redirect()->route('enfants.show', $enfant)
            ->with('succes', 'Enfant ajouté. Son code est ' . $enfant->code . '. Donnez-le à l\'infirmier et au médecin.');
    }

    /** READ (détail) : carnet complet d'un enfant. */
    public function show(Enfant $enfant)
    {
        $this->autoriserLecture($enfant);

        // $carnet : une ligne par vaccin avec échéance et statut calculés
        $carnet = $enfant->carnet();
        $total = $carnet->count();
        $faites = $carnet->where('statut', 'fait')->count();
        $couverture = $total ? round(100 * $faites / $total) : 0;

        return view('enfants.show', compact('enfant', 'carnet', 'total', 'faites', 'couverture'));
    }

    /** Affiche le formulaire de modification. */
    public function edit(Enfant $enfant)
    {
        $this->autoriserParent($enfant);
        return view('enfants.form', compact('enfant'));
    }

    /** UPDATE : enregistre les modifications d'un enfant (le code ne change jamais). */
    public function update(Request $request, Enfant $enfant)
    {
        $this->autoriserParent($enfant);

        $d = $request->validate([
            'nom' => 'required|string|min:2|max:60',
            'date_naissance' => 'required|date|before_or_equal:today',
        ], $this->messages);

        $enfant->update($d);

        return redirect()->route('enfants.show', $enfant)->with('succes', 'Enfant modifié.');
    }

    /** DELETE : supprime un enfant (ses vaccinations sont supprimées en cascade par la base). */
    public function destroy(Enfant $enfant)
    {
        $this->autoriserParent($enfant);
        $enfant->delete();

        return redirect()->route('enfants.index')->with('succes', 'Enfant supprimé.');
    }
}
