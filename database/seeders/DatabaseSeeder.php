<?php

namespace Database\Seeders;

use App\Models\Enfant;
use App\Models\User;
use App\Models\Vaccin;
use App\Models\Vaccination;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Données initiales : calendrier vaccinal tunisien et comptes de démonstration.
 * Commande : php artisan db:seed
 * On peut la relancer sans créer de doublons : les données de démonstration
 * (enfants et vaccinations du compte parent démo) sont recréées à chaque fois.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->calendrier();
        $this->demonstration();
    }

    /**
     * Calendrier national de vaccination de la Tunisie (ministère de la Santé,
     * version de février 2026), de la naissance à 6 ans.
     * Format : [nom du vaccin, âge recommandé en mois].
     * Non repris ici : les rappels de 12 ans (dT, polio orale, HPV pour les filles)
     * et de 18 ans (dT, polio orale), qui concernent les adolescents.
     */
    private function calendrier(): void
    {
        $calendrier = [
            ['BCG', 0],
            ['Hépatite B, dose à la naissance', 0],
            ['Pentavalent, dose 1', 2],
            ['Polio inactivé, dose 1', 2],
            ['Pneumocoque, dose 1', 2],
            ['Pentavalent, dose 2', 3],
            ['Polio inactivé, dose 2', 3],
            ['Pneumocoque, dose 2', 4],
            ['Pentavalent, dose 3', 6],
            ['Polio inactivé, dose 3', 6],
            ['Pneumocoque, dose 3 (rappel)', 11],
            ['Rougeole-rubéole (RR), dose 1', 12],
            ['Hépatite A, dose 1', 12],
            ['Rappel DTC (diphtérie, tétanos, coqueluche)', 18],
            ['Polio oral (rappel)', 18],
            ['Rougeole-rubéole (RR), dose 2', 18],
            ['Hépatite A, dose 2', 18],
            ['Rappel DTCaP (quadrivalent)', 72],
        ];

        foreach ($calendrier as [$nom, $age]) {
            // updateOrCreate : crée le vaccin ou met à jour son âge s'il existe déjà
            Vaccin::updateOrCreate(['nom' => $nom], ['age_mois' => $age]);
        }

        // Supprime les vaccins d'un ancien calendrier (leurs vaccinations partent avec, en cascade)
        Vaccin::whereNotIn('nom', array_column($calendrier, 0))->delete();
    }

    /** Comptes de démonstration (mot de passe : demo1234) et deux enfants avec leur carnet.
     * Codes de démonstration : CV-LINA20 (Lina) et CV-YAS007 (Yassine). */
    private function demonstration(): void
    {
        $parent = $this->compte('Sonia Ben Amor', 'parent@demo.tn', 'parent');
        // L'infirmier enregistre les vaccins ; le médecin consulte seulement
        $infirmier = $this->compte('Amel Gharbi', 'infirmier@demo.tn', 'infirmier');
        $medecin = $this->compte('Dr Karim Trabelsi', 'medecin@demo.tn', 'medecin');

        // On repart d'une base propre pour la démonstration : enfants et vaccinations du parent démo
        Enfant::where('user_id', $parent->id)->delete();

        // Lina, 20 mois : tout est fait jusqu'à 12 mois. À 18 mois, le rappel DTC et le RR 2 sont faits,
        // mais la polio orale et l'hépatite A 2 sont en retard.
        // Les codes de démonstration sont fixes pour les retrouver facilement.
        // Pour un enfant ajouté dans l'application, le code est créé automatiquement.
        $lina = Enfant::create([
            'code' => 'CV-LINA20',
            'user_id' => $parent->id,
            'nom' => 'Lina Ben Amor',
            'date_naissance' => now()->subMonths(20)->toDateString(),
        ]);
        $this->vacciner($lina, $infirmier, [
            // [vaccin, jours après la naissance, numéro de lot]
            ['BCG', 1, 'B2241'],
            ['Hépatite B, dose à la naissance', 1, 'H1187'],
            ['Pentavalent, dose 1', 63, 'P3302'],
            ['Polio inactivé, dose 1', 63, 'V4410'],
            ['Pneumocoque, dose 1', 63, 'C5523'],
            ['Pentavalent, dose 2', 94, 'P3318'],
            ['Polio inactivé, dose 2', 94, 'V4427'],
            ['Pneumocoque, dose 2', 125, 'C5540'],
            ['Pentavalent, dose 3', 187, 'P3355'],
            ['Polio inactivé, dose 3', 187, 'V4452'],
            ['Pneumocoque, dose 3 (rappel)', 341, 'C5611'],
            ['Rougeole-rubéole (RR), dose 1', 369, 'R7720'],
            ['Hépatite A, dose 1', 369, 'A6604'],
            ['Rappel DTC (diphtérie, tétanos, coqueluche)', 561, 'D8815'],
            ['Rougeole-rubéole (RR), dose 2', 561, 'R7748'],
        ]);

        // Lina est déjà dans la liste de patients du médecin. Yassine n'y est pas :
        // pendant la démonstration, le médecin l'ajoute avec son code CV-YAS007.
        $lina->medecins()->syncWithoutDetaching([$medecin->id]);

        // Yassine, 7 mois : vaccins faits jusqu'à 4 mois. La 3e dose de pentavalent
        // et de polio inactivé, prévue à 6 mois, est en retard.
        $yassine = Enfant::create([
            'code' => 'CV-YAS007',
            'user_id' => $parent->id,
            'nom' => 'Yassine Ben Amor',
            'date_naissance' => now()->subMonths(7)->toDateString(),
        ]);
        $this->vacciner($yassine, $infirmier, [
            ['BCG', 1, 'B2305'],
            ['Hépatite B, dose à la naissance', 1, 'H1203'],
            ['Pentavalent, dose 1', 64, 'P3411'],
            ['Polio inactivé, dose 1', 64, 'V4503'],
            ['Pneumocoque, dose 1', 64, 'C5702'],
            ['Pentavalent, dose 2', 96, 'P3425'],
            ['Polio inactivé, dose 2', 96, 'V4517'],
            ['Pneumocoque, dose 2', 127, 'C5718'],
        ]);
    }

    /** Enregistre une liste de vaccinations pour un enfant. */
    private function vacciner(Enfant $enfant, User $infirmier, array $actes): void
    {
        foreach ($actes as [$nom, $jours, $lot]) {
            Vaccination::create([
                'enfant_id' => $enfant->id,
                'vaccin_id' => Vaccin::where('nom', $nom)->firstOrFail()->id,
                'user_id' => $infirmier->id,
                'date_vaccination' => $enfant->date_naissance->copy()->addDays($jours)->toDateString(),
                'lot' => $lot,
            ]);
        }
    }

    /** Crée ou met à jour un compte utilisateur avec mot de passe haché. */
    private function compte(string $nom, string $email, string $role): User
    {
        $u = User::where('email', $email)->first() ?? new User();
        $u->forceFill([
            'name' => $nom,
            'email' => $email,
            'password' => Hash::make('demo1234'),
            'role' => $role,
        ])->save();
        return $u;
    }
}
