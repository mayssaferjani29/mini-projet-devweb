{{--
    ============================================================
    Gabarit principal (layout) de CarnetVax
    ------------------------------------------------------------
    Toutes les pages l'utilisent avec @extends('layouts.app') et
    remplissent deux zones :
      - @section('titre')   : titre de l'onglet du navigateur
      - @section('contenu') : contenu de la page
    Bootstrap 5.3.3 et la police Nunito sont installés en local
    (dossier public/), donc le site marche sans Internet.
    Le thème visuel est dans public/css/carnet.css.
    ============================================================
--}}
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    {{-- Nécessaire au responsive : adapte la page à la largeur de l'écran --}}
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('titre', 'CarnetVax') – CarnetVax</title>

    {{-- 1. Bootstrap, 2. notre thème (dans cet ordre pour que le thème l'emporte) --}}
    <link href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}" rel="stylesheet">
    <link href="{{ asset('css/carnet.css') }}" rel="stylesheet">
</head>
<body>

{{-- ===== Barre de navigation (d-print-none : absente du PDF exporté) ===== --}}
<header class="container pt-3 d-print-none">
    <nav class="navbar navbar-expand-md cv-nav">
        <div class="container-fluid px-0">
            <a class="navbar-brand cv-brand" href="{{ route('enfants.index') }}">
                <span class="cv-logo">C</span> CarnetVax
            </a>

            {{-- Bouton menu : visible seulement sur petit écran --}}
            <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#menuPrincipal"
                    aria-controls="menuPrincipal" aria-expanded="false" aria-label="Afficher ou masquer le menu">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="menuPrincipal">
                {{-- @auth : ce bloc ne s'affiche que pour un utilisateur connecté --}}
                @auth
                    <ul class="navbar-nav me-auto mt-2 mt-md-0 ms-md-3">
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('enfants.index') ? 'active' : '' }}"
                               href="{{ route('enfants.index') }}">{{ ['parent' => 'Tableau de bord', 'infirmier' => 'Rechercher un enfant', 'medecin' => 'Mes patients'][auth()->user()->role] ?? 'Accueil' }}</a>
                        </li>
                        {{-- Seul le parent peut ajouter un enfant --}}
                        @if(auth()->user()->role === 'parent')
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('enfants.create') ? 'active' : '' }}"
                                   href="{{ route('enfants.create') }}">Ajouter un enfant</a>
                            </li>
                        @endif
                    </ul>

                    {{-- Utilisateur connecté : initiale, nom et rôle ({{ }} échappe le texte contre le XSS) --}}
                    <div class="cv-user my-3 my-md-0 me-md-3">
                        <span class="cv-avatar">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr(auth()->user()->name, 0, 1)) }}</span>
                        <span>{{ auth()->user()->name }}</span>
                        <span class="cv-role">{{ ['parent' => 'Parent', 'infirmier' => 'Infirmier', 'medecin' => 'Médecin'][auth()->user()->role] ?? 'Utilisateur' }}</span>
                    </div>

                    {{-- La déconnexion passe par POST avec le jeton @csrf --}}
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="btn btn-outline-primary btn-sm">Se déconnecter</button>
                    </form>
                @endauth
            </div>
        </div>
    </nav>
</header>

{{-- ===== Contenu de la page ===== --}}
<main class="container py-4">

    {{-- Message de succès (envoyé par les contrôleurs avec ->with('succes', ...)) --}}
    @if(session('succes'))
        <div class="alert alert-success d-print-none">{{ session('succes') }}</div>
    @endif

    {{-- Erreurs de validation : $errors est fourni automatiquement par Laravel --}}
    @if($errors->any())
        <div class="alert alert-danger d-print-none">
            <ul class="mb-0">
                @foreach($errors->all() as $erreur)
                    <li>{{ $erreur }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Zone remplie par chaque page --}}
    @yield('contenu')
</main>

<footer class="text-center text-body-secondary small py-3 d-print-none">
    Mini-projet Développement Web · ISTMT
</footer>

{{-- JavaScript de Bootstrap (menu repliable), placé en fin de page --}}
<script src="{{ asset('vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>

{{-- Conserve la position de défilement après l'envoi d'un formulaire (enregistrer, modifier, supprimer).
     Sans ce script, la redirection recharge la page et revient en haut. --}}
<script>
    (function () {
        var cle = 'cv-scroll:' + location.pathname;

        // Avant l'envoi d'un formulaire : mémoriser la position actuelle
        document.addEventListener('submit', function () {
            try { sessionStorage.setItem(cle, String(window.scrollY)); } catch (e) {}
        });

        // Au chargement : revenir à la position mémorisée, puis l'oublier
        try {
            var y = sessionStorage.getItem(cle);
            if (y !== null) {
                sessionStorage.removeItem(cle);
                window.scrollTo(0, parseInt(y, 10));
            }
        } catch (e) {}
    })();
</script>

{{-- Modification d'une vaccination : les champs restent verrouillés tant que l'on n'a pas cliqué sur « Modifier ». --}}
<script>
    document.querySelectorAll('.cv-edit-form').forEach(function (form) {
        var champs  = form.querySelectorAll('input[name="date_vaccination"], input[name="lot"]');
        var editer  = form.querySelector('[data-edit]');
        var valider = form.querySelector('[data-save]');
        var annuler = form.querySelector('[data-cancel]');

        // Verrouille ou déverrouille les champs et change les boutons affichés
        function mode(enEdition) {
            champs.forEach(function (c) { c.disabled = !enEdition; });
            editer.hidden  = enEdition;
            valider.hidden = !enEdition;
            annuler.hidden = !enEdition;
            if (enEdition) { champs[0].focus(); }
        }

        editer.addEventListener('click', function () { mode(true); });

        annuler.addEventListener('click', function () {
            form.reset();   // remet les valeurs d'origine
            mode(false);
        });
    });
</script>

{{-- Boutons de démonstration : un bouton portant data-demo='{"champ":"valeur"}' remplit les champs
     dont l'identifiant (id) est « champ ». {n} dans une valeur devient un nombre unique. --}}
<script>
    document.querySelectorAll('[data-demo]').forEach(function (bouton) {
        bouton.addEventListener('click', function () {
            var valeurs = JSON.parse(bouton.dataset.demo);
            Object.keys(valeurs).forEach(function (id) {
                var champ = document.getElementById(id);
                if (champ) { champ.value = String(valeurs[id]).replace('{n}', Date.now()); }
            });
        });
    });
</script>
</body>
</html>
