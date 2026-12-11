<?php

use App\Models\Enfant;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration : ajoute le code d'identification des enfants.
 *
 * Le code (ex. CV-7K3M9P) est créé quand le parent ajoute son enfant.
 * L'infirmier et le médecin l'utilisent pour ouvrir le carnet.
 *
 * Commande : php artisan migrate
 */
return new class extends Migration
{
    public function up(): void
    {
        // La colonne est d'abord facultative, car des enfants existent peut-être déjà
        Schema::table('enfants', function (Blueprint $table) {
            $table->string('code', 12)->nullable()->unique()->after('id');
        });

        // Donne un code aux enfants déjà enregistrés
        Enfant::whereNull('code')->get()->each(function (Enfant $enfant) {
            $enfant->forceFill(['code' => Enfant::genererCode()])->save();
        });
    }

    public function down(): void
    {
        Schema::table('enfants', function (Blueprint $table) {
            $table->dropUnique(['code']);
            $table->dropColumn('code');
        });
    }
};
