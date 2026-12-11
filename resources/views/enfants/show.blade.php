{{--
    Carnet de vaccination d'un enfant.
    Affiché par EnfantController@show, qui fournit :
      $enfant, $carnet (une ligne par vaccin), $total, $faites, $couverture
    Le parent consulte et exporte ; l'infirmier enregistre, modifie et supprime les vaccinations ;
    le médecin consulte seulement.
--}}
@extends('layouts.app')
@section('titre', 'Carnet de ' . $enfant->nom)

@section('contenu')
@php
    // Rôle de la personne connectée
    $role = auth()->user()->role;
    $parent = $role === 'parent';
    // Seul l'infirmier voit les formulaires d'action sur chaque ligne
    $infirmier = $role === 'infirmier';

    // Texte affiché pour chaque statut (la couleur seule ne suffit pas à le dire)
    $etiquettes = [
        'fait' => 'Fait',
        'retard' => 'En retard',
        'venir' => 'À venir',
        'plus_tard' => 'Plus tard',
    ];
@endphp

{{-- ===== Carte verte : nom de l'enfant, boutons et anneau de couverture ===== --}}
<section class="cv-hero mb-4">
    <div>
        <p class="mb-1 fw-semibold">Carnet de vaccination</p>
        <h1 class="cv-title mb-1">{{ $enfant->nom }}</h1>
        <p class="mb-2">Né(e) le {{ $enfant->date_naissance->format('d/m/Y') }}</p>
        {{-- Code d'identification : le parent le donne à l'infirmier et au médecin --}}
        <p class="mb-3">Code : <strong class="fs-5">{{ $enfant->code }}</strong></p>

        {{-- d-print-none : ces boutons n'apparaissent pas dans le PDF --}}
        <div class="d-flex flex-wrap gap-2 d-print-none">
            {{-- Export PDF : ouvre l'impression, puis « Enregistrer au format PDF » --}}
            <button type="button" class="btn btn-light btn-sm" onclick="window.print()">Exporter en PDF</button>

            {{-- Modifier ou supprimer l'enfant : réservé au parent --}}
            @if($parent)
                <a class="btn btn-light btn-sm" href="{{ route('enfants.edit', $enfant) }}">Modifier</a>
                <form method="POST" action="{{ route('enfants.destroy', $enfant) }}"
                      onsubmit="return confirm('Supprimer cet enfant et tout son carnet ?')">
                    @csrf @method('DELETE')
                    <button class="btn btn-light btn-sm text-danger">Supprimer</button>
                </form>
            @endif
        </div>
    </div>

    <div class="ring" style="--p: {{ $couverture }}; --size: 150px; --w: 16px"
         role="img" aria-label="Taux de couverture : {{ $couverture }} %">
        <span>{{ $couverture }} %</span>
    </div>
</section>

{{-- ===== Résumé : combien de vaccins dans chaque statut ===== --}}
<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <div class="cv-tile cv-green">
            <div class="l">Faits</div>
            <div class="n">{{ $faites }}</div>
            <div class="c">sur {{ $total }}</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="cv-tile cv-pink">
            <div class="l">En retard</div>
            <div class="n">{{ $carnet->where('statut', 'retard')->count() }}</div>
            <div class="c">à rattraper</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="cv-tile cv-yellow">
            <div class="l">À venir</div>
            <div class="n">{{ $carnet->where('statut', 'venir')->count() }}</div>
            <div class="c">dans 30 jours</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="cv-tile cv-grey">
            <div class="l">Plus tard</div>
            <div class="n">{{ $carnet->where('statut', 'plus_tard')->count() }}</div>
            <div class="c">échéance lointaine</div>
        </div>
    </div>
</div>

{{-- ===== Liste des vaccins : une carte par ligne du calendrier ===== --}}
<h2 class="h4 fw-bold mb-3">Vaccins</h2>
@if($role === 'medecin')
    <p class="cv-sub d-print-none">Consultation seule : les vaccinations sont enregistrées par l'infirmier.</p>
@endif
<div class="d-grid gap-3">
    @foreach($carnet as $ligne)
        {{-- La classe cv-vax-STATUT colore le bord gauche de la carte --}}
        <div class="cv-vax cv-vax-{{ $ligne->statut }}">

            {{-- Nom, âge recommandé et échéance --}}
            <div class="cv-vax-main">
                <div class="cv-vax-name">{{ $ligne->vaccin->nom }}</div>
                <div class="cv-vax-meta">
                    {{ $ligne->vaccin->age_mois === 0 ? 'À la naissance' : 'À ' . $ligne->vaccin->age_mois . ' mois' }}
                    · échéance le {{ $ligne->echeance->format('d/m/Y') }}
                </div>
            </div>

            {{-- Statut, puis date et lot si le vaccin est fait --}}
            <div class="cv-vax-state">
                <span class="cv-pill cv-pill-{{ $ligne->statut }}">{{ $etiquettes[$ligne->statut] }}</span>
                @if($ligne->vaccination)
                    <span class="cv-vax-meta">
                        Le {{ $ligne->vaccination->date_vaccination->format('d/m/Y') }}
                        @if($ligne->vaccination->lot) · lot {{ $ligne->vaccination->lot }} @endif
                    </span>
                @endif
            </div>

            {{-- ===== Actions réservées à l'infirmier ===== --}}
            @if($infirmier)
                <div class="cv-vax-actions d-print-none">
                    <div class="d-flex flex-wrap gap-2">

                        @if($ligne->vaccination)
                            {{-- Vaccin déjà enregistré : formulaire de MODIFICATION (PUT).
                                 Les champs sont verrouillés (disabled). Le bouton « Modifier » les déverrouille
                                 (voir le script en bas de layouts/app.blade.php). --}}
                            <form method="POST" action="{{ route('vaccinations.update', $ligne->vaccination) }}"
                                  class="d-flex flex-wrap gap-2 cv-edit-form">
                                @csrf @method('PUT')
                                <input type="date" name="date_vaccination" class="form-control form-control-sm w-auto" required disabled
                                       aria-label="Date de vaccination"
                                       max="{{ now()->toDateString() }}"
                                       value="{{ $ligne->vaccination->date_vaccination->toDateString() }}">
                                <input name="lot" class="form-control form-control-sm w-auto" placeholder="Lot" maxlength="30" disabled
                                       aria-label="Numéro de lot" style="max-width: 110px"
                                       value="{{ $ligne->vaccination->lot }}">

                                {{-- Affiché au départ : déverrouille les champs --}}
                                <button type="button" class="btn btn-outline-primary btn-sm" data-edit>Modifier</button>
                                {{-- Cachés au départ : visibles seulement pendant la modification --}}
                                <button type="submit" class="btn btn-primary btn-sm" data-save hidden>Enregistrer</button>
                                <button type="button" class="btn btn-outline-secondary btn-sm" data-cancel hidden>Annuler</button>
                            </form>

                            {{-- Formulaire séparé de SUPPRESSION (DELETE), avec confirmation --}}
                            <form method="POST" action="{{ route('vaccinations.destroy', $ligne->vaccination) }}"
                                  onsubmit="return confirm('Supprimer cette vaccination ?')">
                                @csrf @method('DELETE')
                                <button class="btn btn-outline-danger btn-sm">Supprimer</button>
                            </form>
                        @else
                            {{-- Vaccin non enregistré : formulaire d'AJOUT (POST) --}}
                            <form method="POST" action="{{ route('vaccinations.store', $enfant) }}" class="d-flex flex-wrap gap-2">
                                @csrf
                                {{-- Champ caché : identifiant du vaccin concerné --}}
                                <input type="hidden" name="vaccin_id" value="{{ $ligne->vaccin->id }}">
                                <input type="date" name="date_vaccination" class="form-control form-control-sm w-auto" required
                                       aria-label="Date de vaccination"
                                       max="{{ now()->toDateString() }}" value="{{ now()->toDateString() }}">
                                <input name="lot" class="form-control form-control-sm w-auto" placeholder="Lot" maxlength="30"
                                       aria-label="Numéro de lot" style="max-width: 110px">
                                <button class="btn btn-primary btn-sm">Enregistrer</button>
                            </form>
                        @endif

                    </div>
                </div>
            @endif
        </div>
    @endforeach
</div>

<p class="cv-sub small mt-3">
    Calendrier de référence : calendrier national de vaccination de la Tunisie (ministère de la Santé), de la naissance à 6 ans.
</p>
@endsection
