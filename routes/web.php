<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\EnfantController;
use App\Http\Controllers\PatientController;
use App\Http\Controllers\VaccinationController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Routes de l'application CarnetVax
|--------------------------------------------------------------------------
| Chaque route associe une URL et une méthode HTTP à une méthode de contrôleur.
| Les groupes « guest » et « auth » filtrent l'accès selon l'état de connexion.
*/

// Page d'accueil : redirige vers le tableau de bord
Route::get('/', fn () => redirect()->route('enfants.index'));

// Routes réservées aux visiteurs NON connectés
Route::middleware('guest')->group(function () {
    Route::get('/connexion', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/connexion', [AuthController::class, 'login']);
    Route::get('/inscription', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/inscription', [AuthController::class, 'register']);
});

// Routes réservées aux utilisateurs connectés (sinon redirection vers /connexion)
Route::middleware('auth')->group(function () {
    Route::post('/deconnexion', [AuthController::class, 'logout'])->name('logout');

    // Recherche d'un enfant par son code (infirmier).
    // throttle : 20 essais par minute au maximum, pour empêcher de deviner des codes.
    Route::get('/recherche', [EnfantController::class, 'rechercher'])
        ->middleware('throttle:20,1')->name('enfants.recherche');

    // Liste des patients du médecin : ajout par code, retrait
    Route::post('/patients', [PatientController::class, 'store'])
        ->middleware('throttle:20,1')->name('patients.store');
    Route::delete('/patients/{enfant}', [PatientController::class, 'destroy'])->name('patients.destroy');

    // CRUD des enfants : génère index, create, store, show, edit, update, destroy
    Route::resource('enfants', EnfantController::class)->parameters(['enfants' => 'enfant']);

    // CRUD des vaccinations (le contrôleur vérifie le rôle infirmier)
    Route::post('/enfants/{enfant}/vaccinations', [VaccinationController::class, 'store'])->name('vaccinations.store');
    Route::put('/vaccinations/{vaccination}', [VaccinationController::class, 'update'])->name('vaccinations.update');
    Route::delete('/vaccinations/{vaccination}', [VaccinationController::class, 'destroy'])->name('vaccinations.destroy');
});
