{{-- Page de connexion : affichée par AuthController@showLogin, envoyée vers AuthController@login --}}
@extends('layouts.app')
@section('titre', 'Connexion')

@section('contenu')
{{-- Grille Bootstrap : colonne centrée, pleine largeur sur mobile --}}
<div class="row justify-content-center">
    <div class="col-12 col-md-7 col-lg-5">
        <div class="cv-card">

            {{-- Bandeau vert en haut de la carte --}}
            <div class="cv-card-head">
                <h1 class="cv-title">Bonjour !</h1>
                <p class="mb-0">Connectez-vous pour ouvrir le carnet de vaccination.</p>
            </div>

            <form method="POST" action="{{ route('login') }}" class="row g-3">
                {{-- Jeton anti-CSRF : obligatoire dans tout formulaire POST Laravel --}}
                @csrf

                <div class="col-12">
                    {{-- for="email" relie l'étiquette au champ (accessibilité) --}}
                    <label for="email" class="form-label">E-mail</label>
                    {{-- old('email') réaffiche la saisie après une erreur --}}
                    <input type="email" id="email" name="email" value="{{ old('email') }}" class="form-control" required>
                </div>

                <div class="col-12">
                    <label for="password" class="form-label">Mot de passe</label>
                    <input type="password" id="password" name="password" class="form-control" required>
                </div>

                <div class="col-12 d-flex flex-wrap gap-2">
                    <button class="btn btn-primary">Se connecter</button>
                    <a class="btn btn-outline-primary" href="{{ route('register') }}">Créer un compte</a>
                </div>
            </form>

            {{-- Boutons de démonstration : remplissent l'e-mail et le mot de passe (visibles seulement si APP_DEBUG=true).
                 Il reste à cliquer sur « Se connecter ». --}}
            @if(config('app.debug'))
                <div class="mt-4">
                    <p class="cv-sub small mb-2">Démonstration : remplir les champs avec un compte (mot de passe demo1234).</p>
                    <div class="d-flex flex-wrap gap-2">
                        <button type="button" class="btn btn-outline-secondary btn-sm" data-demo='{"email":"parent@demo.tn","password":"demo1234"}'>Parent</button>
                        <button type="button" class="btn btn-outline-secondary btn-sm" data-demo='{"email":"infirmier@demo.tn","password":"demo1234"}'>Infirmier</button>
                        <button type="button" class="btn btn-outline-secondary btn-sm" data-demo='{"email":"medecin@demo.tn","password":"demo1234"}'>Médecin</button>
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
