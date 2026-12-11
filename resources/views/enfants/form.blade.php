{{--
    Formulaire d'un enfant, utilisé pour l'ajout ET la modification.
    $enfant->exists vaut true si l'enfant est déjà enregistré (modification).
--}}
@extends('layouts.app')
@section('titre', $enfant->exists ? 'Modifier l\'enfant' : 'Ajouter un enfant')

@section('contenu')
<div class="row justify-content-center">
    <div class="col-12 col-md-8 col-lg-6">
        <div class="cv-card">

            <div class="cv-card-head">
                <h1 class="cv-title">{{ $enfant->exists ? 'Modifier l\'enfant' : 'Ajouter un enfant' }}</h1>
                <p class="mb-0">
                    {{ $enfant->exists
                        ? 'Code de l\'enfant : ' . $enfant->code
                        : 'Un code est créé à l\'enregistrement. Il permet à l\'infirmier et au médecin d\'ouvrir le carnet.' }}
                </p>
            </div>

            {{-- Ajout : POST vers enfants.store. Modification : PUT vers enfants.update --}}
            <form method="POST" class="row g-3"
                  action="{{ $enfant->exists ? route('enfants.update', $enfant) : route('enfants.store') }}">
                @csrf
                {{-- Les navigateurs n'envoient que GET et POST : @method simule PUT --}}
                @if($enfant->exists) @method('PUT') @endif

                <div class="col-12">
                    <label for="nom" class="form-label">Nom complet</label>
                    {{-- old() : valeur saisie après une erreur, sinon valeur actuelle de l'enfant --}}
                    <input id="nom" name="nom" class="form-control" maxlength="60" required
                           value="{{ old('nom', $enfant->nom) }}">
                </div>

                <div class="col-12">
                    <label for="date_naissance" class="form-label">Date de naissance</label>
                    {{-- max : bloque les dates futures (le serveur refait aussi cette vérification) --}}
                    <input type="date" id="date_naissance" name="date_naissance" class="form-control" required
                           max="{{ now()->toDateString() }}"
                           value="{{ old('date_naissance', optional($enfant->date_naissance)->toDateString()) }}">
                </div>

                {{-- Boutons de démonstration (ajout seulement, visibles si APP_DEBUG=true) --}}
                @if(config('app.debug') && !$enfant->exists)
                    <div class="col-12 d-flex flex-wrap align-items-center gap-2">
                        <span class="cv-sub small">Démonstration :</span>
                        <button type="button" class="btn btn-outline-secondary btn-sm"
                                data-demo='{"nom":"Rim Mansouri","date_naissance":"{{ now()->subMonths(8)->toDateString() }}"}'>Bébé de 8 mois</button>
                        <button type="button" class="btn btn-outline-secondary btn-sm"
                                data-demo='{"nom":"Omar Cherif","date_naissance":"{{ now()->subMonths(30)->toDateString() }}"}'>Enfant de 30 mois</button>
                    </div>
                @endif

                <div class="col-12 d-flex flex-wrap gap-2">
                    <button class="btn btn-primary">Enregistrer</button>
                    <a class="btn btn-outline-primary" href="{{ route('enfants.index') }}">Annuler</a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
