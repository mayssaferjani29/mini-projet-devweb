<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration : liste des patients de chaque médecin.
 *
 * Le médecin ajoute un enfant à sa liste avec le code donné par le parent.
 * Ensuite, il consulte ses patients sans ressaisir le code.
 *
 * Commande : php artisan migrate
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patients', function (Blueprint $table) {
            $table->id();
            // Le médecin (table users) et l'enfant suivi ; supprimer l'un supprime le lien
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('enfant_id')->constrained('enfants')->cascadeOnDelete();
            $table->timestamps();
            // Un enfant ne figure qu'une fois dans la liste d'un médecin
            $table->unique(['user_id', 'enfant_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patients');
    }
};
