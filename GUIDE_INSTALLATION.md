# Guide d'installation – CarnetVax (carnet de vaccination numérique)

Mini-projet Développement Web – ISTMT, Université de Tunis El Manar.

## 1. Prérequis

- Windows avec **XAMPP** (PHP 8.2 ou plus, MySQL)
- **Composer** (https://getcomposer.org)
- **Visual Studio Code** (ou tout autre éditeur)
- Extensions PHP activées dans `C:\xampp\php\php.ini` : `zip`, `curl`, `openssl`, `mbstring`, `fileinfo`, `pdo_mysql`

Vérification dans un terminal :

```
php -v
composer -V
```

## 2. Installation

1. Décompresser l'archive du projet dans `C:\xampp\htdocs\carnet-vaccination`.
2. Ouvrir un terminal dans ce dossier, puis installer les dépendances :
   ```
   composer install
   ```
3. Créer le fichier de configuration et la clé de l'application :
   ```
   copy .env.example .env
   php artisan key:generate
   ```
4. Démarrer **MySQL** depuis le panneau de contrôle XAMPP.
5. Dans phpMyAdmin (`http://localhost/phpmyadmin`), créer la base `carnet_vaccination` (interclassement `utf8mb4_general_ci`).
6. Dans `.env`, renseigner la connexion à la base :
   ```
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=carnet_vaccination
   DB_USERNAME=root
   DB_PASSWORD=
   ```

## 3. Création des tables et des données

```
php artisan migrate
php artisan db:seed
```

La première commande crée les tables (`users`, `enfants`, `vaccins`, `vaccinations`). La seconde charge le calendrier vaccinal tunisien et les comptes de démonstration (deux enfants avec un carnet en partie rempli).

Si la base contient déjà les données de la version précédente, relancer `php artisan db:seed` suffit. L'ancien calendrier d'exemple et l'ancien enfant de démonstration sont remplacés. Les comptes créés à la main et leurs enfants ne sont pas touchés, mais leurs vaccinations liées à d'anciens vaccins sont supprimées.

## 4. Lancement

```
php artisan serve
```

Ouvrir `http://127.0.0.1:8000` dans le navigateur.

### Mise à jour depuis la version précédente

Après avoir remplacé les fichiers, lancer :

```
php artisan migrate
php artisan db:seed
```

La première commande ajoute le code aux enfants déjà enregistrés et crée la table des patients du médecin. La seconde crée le compte infirmier de démonstration, recrée les deux enfants de démonstration avec leurs codes et place Lina dans la liste de patients du médecin. Les anciens comptes « médecin » ne peuvent plus enregistrer de vaccins : il faut créer un compte « infirmier ».

## 5. Utilisation

Comptes de démonstration (mot de passe : `demo1234`) :

| Rôle | E-mail | Droits |
|---|---|---|
| Parent | parent@demo.tn | Ajouter, modifier, supprimer ses enfants ; consulter leur carnet ; exporter en PDF |
| Infirmier | infirmier@demo.tn | Ouvrir un carnet avec le code de l'enfant ; enregistrer, modifier, supprimer les vaccinations |
| Médecin | medecin@demo.tn | Ajouter un enfant à sa liste de patients avec son code, puis consulter leurs carnets sans code (vaccins faits ou non) |

Chaque enfant reçoit un code unique (par exemple `CV-7K3M9P`) au moment où le parent l'ajoute. Le parent le donne à l'infirmier et au médecin.

- L'infirmier saisit le code dans « Rechercher un enfant » pour ouvrir le carnet et enregistrer les vaccins.
- Le médecin saisit le code une seule fois, dans « Ajouter un patient ». L'enfant reste ensuite dans sa liste « Mes patients », qu'il consulte sans code. Il peut retirer un patient de sa liste.

Codes de démonstration : `CV-LINA20` (Lina, déjà patiente du médecin de démonstration) et `CV-YAS007` (Yassine, à ajouter pendant la démonstration).

**Boutons de démonstration.** Des petits boutons « Démonstration » remplissent les champs d'un clic : comptes sur la page de connexion, rôles sur l'inscription, enfant sur le formulaire d'ajout, codes sur les pages de recherche et d'ajout de patient. Ils s'affichent seulement quand `APP_DEBUG=true` dans `.env` (valeur par défaut en local) et disparaissent quand elle vaut `false`.

Parcours conseillé :

1. Se connecter en parent, ajouter un enfant et noter son code, ou ouvrir un enfant de démonstration.
2. Se déconnecter, puis se connecter en infirmier.
3. Saisir le code de l'enfant, puis cliquer sur **Enregistrer** en face d'un vaccin (date et numéro de lot).
4. Se déconnecter, puis se connecter en médecin. Sa liste « Mes patients » contient Lina. Ajouter Yassine avec le code `CV-YAS007`, puis ouvrir son carnet : il s'affiche en lecture seule, avec les vaccins faits et ceux en retard.
5. Cliquer sur **Exporter en PDF** et choisir « Enregistrer au format PDF ».

## 6. Structure du code

| Dossier ou fichier | Rôle |
|---|---|
| `routes/web.php` | Routes de l'application |
| `app/Http/Controllers/` | Logique : authentification, enfants, vaccinations |
| `app/Models/` | Modèles de données : `Enfant` (avec son code), `Vaccin`, `Vaccination` |
| `database/migrations/` | Structure de la base de données |
| `database/seeders/` | Données initiales |
| `resources/views/` | Pages HTML (Blade) mises en forme avec Bootstrap |
| `public/vendor/bootstrap/` | Bootstrap 5.3.3 (installé en local) |
| `public/css/carnet.css` | Thème visuel : couleurs, cartes arrondies, anneaux de progression |
| `public/fonts/` | Police Nunito (installée en local) |

## 7. Sécurité

- Mots de passe hachés (`Hash::make`).
- Protection CSRF sur tous les formulaires.
- Requêtes SQL générées par Eloquent (protection contre l'injection SQL).
- Échappement automatique des affichages Blade (protection contre le XSS).
- Validation des entrées côté serveur.
- Contrôle d'accès par rôle : un parent n'accède qu'aux carnets de ses enfants ; seul l'infirmier modifie les vaccinations ; l'infirmier ouvre un carnet avec le code de l'enfant ; le médecin n'ouvre que les carnets de sa liste de patients, alimentée avec le code (recherches limitées à 20 essais par minute).

## 8. Limites connues

- Le calendrier vaccinal suit le calendrier national tunisien (version de février 2026) pour les enfants de 0 à 6 ans. Les rappels de 12 ans (dT, polio orale, HPV pour les filles) et de 18 ans ne sont pas inclus. Il est à comparer avec le document officiel du ministère de la Santé avant la soutenance. Les âges se modifient dans `database/seeders/DatabaseSeeder.php`.
- Les rôles « infirmier » et « médecin » se choisissent librement à l'inscription ; un système réel le ferait valider par un administrateur.
