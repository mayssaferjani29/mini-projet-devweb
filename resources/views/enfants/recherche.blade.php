{{--
    Page d'accueil de l'infirmier et du médecin : recherche d'un enfant par son code.
    Affichée par EnfantController@index. Variable fournie :
      $recents : les derniers enfants ouverts pendant la session
--}}
@extends('layouts.app')
@section('titre', 'Rechercher un enfant')

@section('contenu')
@php
    $role = 'infirmier'; // cette page n'est affichée qu'à l'infirmier
    $prenom = \Illuminate\Support\Str::before(auth()->user()->name, ' ');
@endphp

<div class="mb-4">
    <h1 class="cv-title">Bonjour, {{ $prenom }}</h1>
    <p class="cv-sub">
        {{ $role === 'infirmier'
            ? 'Saisissez le code de l\'enfant pour ouvrir son carnet et enregistrer ses vaccins.'
            : 'Saisissez le code de l\'enfant pour consulter son carnet.' }}
    </p>
</div>

<div class="row justify-content-center">
    <div class="col-12 col-md-8 col-lg-6">
        <div class="cv-card">
            <div class="cv-card-head">
                <h2 class="cv-title">Code de l'enfant</h2>
                <p class="mb-0">Ce code est donné par le parent, par exemple CV-7K3M9P.</p>
            </div>

            {{-- Formulaire en GET : le code est transmis dans l'adresse (?code=...) --}}
            <form method="GET" action="{{ route('enfants.recherche') }}" class="row g-3">
                <div class="col-12">
                    <label for="code" class="form-label">Code</label>
                    <input id="code" name="code" class="form-control form-control-lg text-uppercase" maxlength="12"
                           placeholder="CV-XXXXXX" required autofocus autocomplete="off"
                           value="{{ old('code') }}">
                    @error('code') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                </div>
                <div class="col-12">
                    <button class="btn btn-primary">Ouvrir le carnet</button>
                </div>

                {{-- Boutons de démonstration : remplissent le champ (visibles seulement si APP_DEBUG=true) --}}
                @if(config('app.debug'))
                    <div class="col-12 d-flex flex-wrap align-items-center gap-2 d-print-none">
                        <span class="cv-sub small">Démonstration :</span>
                        <button type="button" class="btn btn-outline-secondary btn-sm" data-demo='{"code":"CV-LINA20"}'>Code de Lina</button>
                        <button type="button" class="btn btn-outline-secondary btn-sm" data-demo='{"code":"CV-YAS007"}'>Code de Yassine</button>
                    </div>
                @endif
            </form>
        </div>

        {{-- Derniers carnets ouverts : évite de ressaisir le code --}}
        @if($recents->isNotEmpty())
            <h2 class="h5 fw-bold mt-4 mb-3">Ouverts récemment</h2>
            <div class="d-grid gap-2">
                @foreach($recents as $e)
                    <a class="cv-card d-flex justify-content-between align-items-center text-decoration-none py-3"
                       href="{{ route('enfants.show', $e) }}">
                        <span class="fw-bold">{{ $e->nom }}</span>
                        <span class="cv-pill cv-pill-plus_tard">{{ $e->code }}</span>
                    </a>
                @endforeach
            </div>
        @endif
    </div>
</div>
@endsection
