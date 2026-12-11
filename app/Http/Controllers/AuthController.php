<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

/**
 * Authentification : connexion, inscription et déconnexion.
 *
 * Sécurité mise en place :
 *  - validation de toutes les entrées côté serveur ;
 *  - mot de passe haché avec Hash::make (jamais stocké en clair) ;
 *  - régénération de la session après connexion (contre la fixation de session) ;
 *  - jeton CSRF vérifié automatiquement sur chaque formulaire POST.
 */
class AuthController extends Controller
{
    /** Messages d'erreur de validation en français. */
    private array $messages = [
        'required' => 'Ce champ est obligatoire.',
        'email' => 'Adresse e-mail invalide.',
        'email.unique' => 'Cette adresse e-mail est déjà utilisée.',
        'name.min' => 'Le nom doit contenir au moins 2 caractères.',
        'password.min' => 'Le mot de passe doit contenir au moins 8 caractères.',
        'password.confirmed' => 'La confirmation du mot de passe ne correspond pas.',
        'role.in' => 'Rôle invalide.',
    ];

    /** Affiche le formulaire de connexion. */
    public function showLogin()
    {
        return view('auth.login');
    }

    /** Traite le formulaire de connexion. */
    public function login(Request $request)
    {
        // 1. Validation des champs reçus
        $identifiants = $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ], $this->messages);

        // 2. Auth::attempt compare le mot de passe saisi avec le hachage enregistré
        if (Auth::attempt($identifiants)) {
            $request->session()->regenerate();
            return redirect()->route('enfants.index');
        }

        // 3. Échec : retour au formulaire avec un message volontairement général
        return back()->withErrors(['email' => 'E-mail ou mot de passe incorrect.'])->onlyInput('email');
    }

    /** Affiche le formulaire d'inscription. */
    public function showRegister()
    {
        return view('auth.register');
    }

    /** Traite le formulaire d'inscription. */
    public function register(Request $request)
    {
        // 1. Validation : « unique:users,email » vérifie l'absence de doublon en base
        $d = $request->validate([
            'name' => 'required|string|min:2|max:60',
            'email' => 'required|email|max:100|unique:users,email',
            'password' => 'required|min:8|confirmed',
            'role' => 'required|in:parent,infirmier,medecin',
        ], $this->messages);

        // 2. Création du compte avec mot de passe haché
        $user = new User();
        $user->forceFill([
            'name' => $d['name'],
            'email' => $d['email'],
            'password' => Hash::make($d['password']),
            'role' => $d['role'],
        ])->save();

        // 3. Connexion automatique après inscription
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('enfants.index');
    }

    /** Déconnecte l'utilisateur et invalide sa session. */
    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
