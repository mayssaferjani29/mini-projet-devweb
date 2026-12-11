{{--
    Tableau de bord : couverture vaccinale, statistiques et liste des enfants.
    Le parent y voit ses enfants ; le médecin y voit ses patients et peut en ajouter avec un code.
    Affiché par EnfantController@index, qui fournit :
      $lignes     : une entrée ['enfant' => ..., 'carnet' => ...] par enfant
      $total      : nombre de vaccins du calendrier de référence
      $retards    : vaccins en retard (tous enfants confondus)
      $venir      : vaccins à faire dans les 30 jours
      $faites     : vaccins déjà faits
      $couverture : taux de couverture en %
--}}
@extends('layouts.app')
@section('titre', 'Tableau de bord')

@section('contenu')
@php
    // Prénom affiché dans le message d'accueil
    $prenom = \Illuminate\Support\Str::before(auth()->user()->name, ' ');
    // Nombre de vaccins attendus au total : un calendrier complet par enfant
    $prevus = $lignes->count() * $total;
    $medecin = auth()->user()->role === 'medecin';
@endphp

{{-- ===== Message d'accueil ===== --}}
<div class="mb-4">
    <h1 class="cv-title">Bonjour, {{ $prenom }}</h1>
    <p class="cv-sub">
        {{ $medecin ? 'Voici l\'état des carnets de vos patients.' : 'Voici l\'état des carnets de vos enfants.' }}
    </p>
</div>

{{-- ===== Médecin : ajout d'un patient avec le code donné par le parent ===== --}}
@if($medecin)
    <div class="cv-card mb-4">
        <h2 class="h5 fw-bold mb-1">Ajouter un patient</h2>
        <p class="cv-sub small mb-3">Saisissez le code donné par le parent, par exemple CV-7K3M9P. L'enfant reste ensuite dans votre liste.</p>
        <form method="POST" action="{{ route('patients.store') }}" class="d-flex flex-wrap gap-2">
            @csrf
            <input id="code" name="code" class="form-control w-auto text-uppercase" maxlength="12"
                   placeholder="CV-XXXXXX" required autocomplete="off" value="{{ old('code') }}">
            <button class="btn btn-primary">Ajouter</button>
        </form>
        @error('code') <div class="text-danger small mt-2">{{ $message }}</div> @enderror

        {{-- Boutons de démonstration : remplissent le champ (visibles seulement si APP_DEBUG=true) --}}
        @if(config('app.debug'))
            <div class="d-flex flex-wrap align-items-center gap-2 mt-3 d-print-none">
                <span class="cv-sub small">Démonstration :</span>
                <button type="button" class="btn btn-outline-secondary btn-sm" data-demo='{"code":"CV-YAS007"}'>Code de Yassine</button>
                <button type="button" class="btn btn-outline-secondary btn-sm" data-demo='{"code":"CV-LINA20"}'>Code de Lina</button>
            </div>
        @endif
    </div>
@endif

{{-- ===== Carte verte : taux de couverture avec son anneau ===== --}}
<section class="cv-hero mb-4">
    <div>
        <h2 class="h4 fw-bold mb-1">Couverture vaccinale</h2>
        <p class="mb-1">{{ $faites }} vaccin(s) faits sur {{ $prevus }} prévus</p>
        <p class="mb-0 fw-semibold">{{ $retards }} en retard, {{ $venir }} à venir</p>
    </div>
    {{-- L'anneau lit la variable --p : voir public/css/carnet.css --}}
    <div class="ring" style="--p: {{ $couverture }}; --size: 150px; --w: 16px"
         role="img" aria-label="Taux de couverture : {{ $couverture }} %">
        <span>{{ $couverture }} %</span>
    </div>
</section>

{{-- ===== Quatre tuiles colorées (2 par ligne sur mobile, 4 sur grand écran) ===== --}}
<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <div class="cv-tile cv-blue">
            <div class="l">Enfants</div>
            <div class="n">{{ $lignes->count() }}</div>
            <div class="c">suivi(s)</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="cv-tile cv-pink">
            <div class="l">En retard</div>
            <div class="n">{{ $retards }}</div>
            <div class="c">vaccin(s)</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="cv-tile cv-yellow">
            <div class="l">À venir</div>
            <div class="n">{{ $venir }}</div>
            <div class="c">dans 30 jours</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="cv-tile cv-green">
            <div class="l">Faits</div>
            <div class="n">{{ $faites }}</div>
            <div class="c">vaccin(s)</div>
        </div>
    </div>
</div>

{{-- ===== Liste des enfants ===== --}}
<div class="d-flex justify-content-between align-items-center mb-3">
    <h2 class="h4 fw-bold mb-0">{{ $medecin ? 'Patients' : 'Enfants' }}</h2>
    {{-- Le bouton d'ajout n'existe que pour un parent --}}
    @if(!$medecin)
        <a class="btn btn-primary btn-sm" href="{{ route('enfants.create') }}">Ajouter un enfant</a>
    @endif
</div>

<div class="row g-3">
    {{-- @forelse : boucle avec un cas « liste vide » (@empty) --}}
    @forelse($lignes as $l)
        @php
            // Calculs d'affichage pour cet enfant
            $nbRetard = $l['carnet']->where('statut', 'retard')->count();
            $nbFait = $l['carnet']->where('statut', 'fait')->count();
            $pourcent = $total ? round(100 * $nbFait / $total) : 0;
        @endphp
        <div class="col-12 col-md-6 col-lg-4">
            <div class="cv-card h-100 d-flex flex-column gap-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="ring" style="--p: {{ $pourcent }}; --size: 80px; --w: 10px"
                         role="img" aria-label="Couverture de {{ $l['enfant']->nom }} : {{ $pourcent }} %">
                        <span>{{ $pourcent }}%</span>
                    </div>
                    <div>
                        <h3 class="h5 fw-bold mb-0">{{ $l['enfant']->nom }}</h3>
                        <div class="cv-sub small">Né(e) le {{ $l['enfant']->date_naissance->format('d/m/Y') }}</div>
                        {{-- Code à donner à l'infirmier et au médecin --}}
                        <div class="small fw-bold">Code : {{ $l['enfant']->code }}</div>
                    </div>
                </div>

                <div class="d-flex justify-content-between align-items-center">
                    {{-- Pastille rouge s'il y a des retards, verte sinon --}}
                    @if($nbRetard)
                        <span class="cv-pill cv-pill-retard">{{ $nbRetard }} en retard</span>
                    @else
                        <span class="cv-pill cv-pill-fait">À jour</span>
                    @endif
                    <span class="cv-sub small">{{ $nbFait }} sur {{ $total }} vaccins</span>
                </div>

                <div class="d-flex gap-2 mt-auto">
                    <a class="btn btn-primary flex-fill" href="{{ route('enfants.show', $l['enfant']) }}">Ouvrir le carnet</a>
                    {{-- Le médecin peut retirer un patient de sa liste (le carnet reste intact) --}}
                    @if($medecin)
                        <form method="POST" action="{{ route('patients.destroy', $l['enfant']) }}"
                              onsubmit="return confirm('Retirer ce patient de votre liste ?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-outline-primary">Retirer</button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    @empty
        <div class="col-12">
            <div class="cv-card cv-empty">
                @if($medecin)
                    <p class="mb-0">Aucun patient pour le moment. Ajoutez un enfant avec son code.</p>
                @else
                    <p class="mb-3">Aucun enfant enregistré pour le moment.</p>
                    <a class="btn btn-primary" href="{{ route('enfants.create') }}">Ajouter un enfant</a>
                @endif
            </div>
        </div>
    @endforelse
</div>
@endsection
