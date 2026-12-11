<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration : structure de la base de données du carnet de vaccination.
 *
 * Modèle de données :
 *   users (1) ──< enfants (1) ──< vaccinations >── (1) vaccins
 *   users (médecin) ──< vaccinations
 *
 * Commande : php artisan migrate
 */
return new class extends Migration
{
    /** Crée les tables. */
    public function up(): void
    {
        // Ajoute le rôle à la table « users » fournie par Laravel : parent ou medecin
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('parent');
        });

        // Enfants suivis, rattachés à un parent
        Schema::create('enfants', function (Blueprint $table) {
            $table->id();
            // Clé étrangère vers users ; cascadeOnDelete : supprimer le parent supprime ses enfants
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('nom', 60);
            $table->date('date_naissance');
            $table->timestamps();
        });

        // Calendrier vaccinal de référence
        Schema::create('vaccins', function (Blueprint $table) {
            $table->id();
            $table->string('nom', 80);
            $table->unsignedSmallInteger('age_mois'); // âge recommandé, en mois
            $table->timestamps();
        });

        // Vaccinations réalisées
        Schema::create('vaccinations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('enfant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vaccin_id')->constrained()->cascadeOnDelete();
            // Médecin ayant enregistré l'acte ; reste vide si son compte est supprimé
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->date('date_vaccination');
            $table->string('lot', 30)->nullable();
            $table->timestamps();
            // Un même vaccin ne peut être enregistré qu'une fois par enfant
            $table->unique(['enfant_id', 'vaccin_id']);
        });
    }

    /** Annule la migration (php artisan migrate:rollback). */
    public function down(): void
    {
        Schema::dropIfExists('vaccinations');
        Schema::dropIfExists('vaccins');
        Schema::dropIfExists('enfants');
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('role');
        });
    }
};
