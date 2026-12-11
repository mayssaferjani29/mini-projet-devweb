<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Enfant suivi (table « enfants »), identifié par un code unique (CV-XXXXXX).
 * Un parent (User) possède plusieurs enfants ; un enfant a plusieurs vaccinations.
 */
class Enfant extends Model
{
    protected $fillable = ['user_id', 'nom', 'date_naissance', 'code'];

    protected $casts = ['date_naissance' => 'date'];

    /**
     * Les adresses utilisent le code de l'enfant et non son numéro :
     * /enfants/CV-7K3M9P au lieu de /enfants/3 (un numéro se devine, pas un code).
     */
    public function getRouteKeyName(): string
    {
        return 'code';
    }

    /** À la création d'un enfant, un code unique lui est attribué s'il n'en a pas. */
    protected static function booted(): void
    {
        static::creating(function (Enfant $enfant) {
            if (empty($enfant->code)) {
                $enfant->code = self::genererCode();
            }
        });
    }

    /**
     * Génère un code unique de la forme CV-XXXXXX.
     * Les lettres et chiffres faciles à confondre (O/0, I/1) sont exclus
     * pour que le code se recopie sans erreur.
     */
    public static function genererCode(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

        do {
            $code = 'CV-';
            for ($i = 0; $i < 6; $i++) {
                $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
        } while (self::where('code', $code)->exists()); // recommence si le code existe déjà

        return $code;
    }

    /** Le parent de l'enfant (relation N-1). */
    public function parent()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** Les médecins qui ont cet enfant dans leur liste de patients (relation N-N, table « patients »). */
    public function medecins()
    {
        return $this->belongsToMany(User::class, 'patients', 'enfant_id', 'user_id')->withTimestamps();
    }

    /** Les vaccinations déjà réalisées (relation 1-N). */
    public function vaccinations()
    {
        return $this->hasMany(Vaccination::class);
    }

    /**
     * Construit le carnet : une ligne par vaccin du calendrier de référence.
     *
     * Pour chaque vaccin :
     *  - échéance = date de naissance + âge recommandé (en mois) ;
     *  - statut :
     *      fait      : une vaccination est enregistrée ;
     *      retard    : échéance dépassée et vaccin non fait ;
     *      venir     : échéance dans les 30 prochains jours ;
     *      plus_tard : échéance plus lointaine.
     */
    public function carnet()
    {
        // Vaccinations déjà faites, indexées par identifiant de vaccin pour un accès direct
        $faites = $this->vaccinations()->get()->keyBy('vaccin_id');

        return Vaccin::orderBy('age_mois')->orderBy('id')->get()->map(function ($vaccin) use ($faites) {
            $echeance = $this->date_naissance->copy()->addMonths($vaccin->age_mois);
            $vaccination = $faites->get($vaccin->id);

            if ($vaccination) {
                $statut = 'fait';
            } elseif ($echeance->lt(today())) {
                $statut = 'retard';
            } elseif ($echeance->lte(today()->addDays(30))) {
                $statut = 'venir';
            } else {
                $statut = 'plus_tard';
            }

            return (object) [
                'vaccin' => $vaccin,
                'echeance' => $echeance,
                'statut' => $statut,
                'vaccination' => $vaccination,
            ];
        });
    }
}
