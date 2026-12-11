{{-- Page d'inscription : affichée par AuthController@showRegister, envoyée vers AuthController@register --}}
@extends('layouts.app')
@section('titre', 'Créer un compte')

@section('contenu')
<div class="row justify-content-center">
    <div class="col-12 col-md-8 col-lg-6">
        <div class="cv-card">

            <div class="cv-card-head">
                <h1 class="cv-title">Créer un compte</h1>
                <p class="mb-0">Parent, infirmier ou médecin, choisissez votre espace.</p>
            </div>

            {{-- row g-3 : formulaire en grille avec espace entre les champs --}}
            <form method="POST" action="{{ route('register') }}" class="row g-3">
                @csrf

                <div class="col-12">
                    <label for="name" class="form-label">Nom</label>
                    <input id="name" name="name" value="{{ old('name') }}" class="form-control" maxlength="60" required>
                </div>

                <div class="col-12">
                    <label for="email" class="form-label">E-mail</label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}" class="form-control" required>
                </div>

                {{-- Deux champs côte à côte à partir de 768 px (col-md-6) --}}
                <div class="col-md-6">
                    <label for="password" class="form-label">Mot de passe (8 caractères minimum)</label>
                    <input type="password" id="password" name="password" class="form-control" required>
                </div>

                {{-- Le nom « password_confirmation » est reconnu par la règle « confirmed » du contrôleur --}}
                <div class="col-md-6">
                    <label for="password_confirmation" class="form-label">Confirmer le mot de passe</label>
                    <input type="password" id="password_confirmation" name="password_confirmation" class="form-control" required>
                </div>

                <div class="col-12">
                    <label for="role" class="form-label">Rôle</label>
                    <select id="role" name="role" class="form-select">
                        {{-- @selected garde le choix si le formulaire revient avec des erreurs --}}
                        <option value="parent" @selected(old('role') === 'parent')>Parent</option>
                        <option value="infirmier" @selected(old('role') === 'infirmier')>Infirmier</option>
                        <option value="medecin" @selected(old('role') === 'medecin')>Médecin</option>
                    </select>
                </div>

                {{-- Boutons de démonstration (visibles seulement si APP_DEBUG=true). {n} devient un nombre unique. --}}
                @if(config('app.debug'))
                    <div class="col-12 d-flex flex-wrap align-items-center gap-2">
                        <span class="cv-sub small">Démonstration :</span>
                        <button type="button" class="btn btn-outline-secondary btn-sm" data-demo='{"name":"Nadia Hamdi","email":"parent.{n}@demo.tn","password":"demo1234","password_confirmation":"demo1234","role":"parent"}'>Parent</button>
                        <button type="button" class="btn btn-outline-secondary btn-sm" data-demo='{"name":"Sami Jebali","email":"infirmier.{n}@demo.tn","password":"demo1234","password_confirmation":"demo1234","role":"infirmier"}'>Infirmier</button>
                        <button type="button" class="btn btn-outline-secondary btn-sm" data-demo='{"name":"Dr Leila Mrad","email":"medecin.{n}@demo.tn","password":"demo1234","password_confirmation":"demo1234","role":"medecin"}'>Médecin</button>
                    </div>
                @endif

                <div class="col-12 d-flex flex-wrap gap-2">
                    <button class="btn btn-primary">Créer le compte</button>
                    <a class="btn btn-outline-primary" href="{{ route('login') }}">J'ai déjà un compte</a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
