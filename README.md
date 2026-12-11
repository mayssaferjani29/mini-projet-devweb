# CarnetVax, carnet de vaccination numérique

Mini-projet du module Développement Web (classe CI-GBM2TIS), ISTMT, Université de Tunis El Manar. Encadrement : Dr Marwa Ben Ammar. Soutenance du 11/12/2026.

CarnetVax est une application web qui remplace le carnet de vaccination papier d'un enfant. Le parent crée le dossier de son enfant, l'infirmier enregistre les vaccins réalisés, et le médecin consulte l'état du carnet de ses patients.

## Fonctionnalités

- Inscription et connexion avec trois rôles : parent, infirmier, médecin.
- Le parent ajoute, modifie et supprime ses enfants. Un code unique du type `CV-7K3M9P` est créé à chaque ajout.
- L'infirmier ouvre un carnet à partir du code de l'enfant, puis enregistre, modifie ou supprime une vaccination (date et numéro de lot).
- Le médecin ajoute un enfant à sa liste de patients avec le code, puis consulte les carnets de tous ses patients sans le ressaisir, en lecture seule.
- Le calendrier vaccinal tunisien (0 à 6 ans) est intégré. Chaque vaccin est affiché comme fait, à venir, à venir dans moins de 30 jours ou en retard.
- Export du carnet en PDF depuis le navigateur.

## Technologies

| Partie | Outil |
|---|---|
| Back-end | Laravel (PHP 8.2 ou plus) |
| Front-end | Bootstrap 5.3.3, police Nunito, thème `public/css/carnet.css` |
| Base de données | MySQL (XAMPP) |
| Moteur de pages | Blade |
| Éditeur | Visual Studio Code |

## Installation

Ces étapes permettent de faire fonctionner le projet sur un ordinateur Windows, après l'avoir récupéré depuis GitHub. Chaque commande se tape dans un terminal (PowerShell, ou le terminal intégré de Visual Studio Code).

### 1. Installer les outils

| Outil | Rôle | Où le trouver |
|---|---|---|
| XAMPP (PHP 8.2 ou plus, MySQL) | fournit PHP et la base de données | apachefriends.org |
| Composer | télécharge les bibliothèques de Laravel | getcomposer.org |
| Git | récupère le projet depuis GitHub | git-scm.com |
| Visual Studio Code | éditeur de code, facultatif | code.visualstudio.com |

Après l'installation, fermer puis rouvrir le terminal et vérifier que les trois commandes suivantes affichent un numéro de version :

```bash
php -v
composer -V
git --version
```

Si `php` n'est pas reconnu, ajouter `C:\xampp\php` à la variable d'environnement `Path` de Windows, puis rouvrir le terminal.

### 2. Activer les extensions PHP

Ouvrir le fichier `C:\xampp\php\php.ini` et vérifier que les lignes suivantes ne commencent pas par un point-virgule. Si elles en ont un, l'enlever :

```
extension=zip
extension=curl
extension=openssl
extension=mbstring
extension=fileinfo
extension=pdo_mysql
```

Sans cela, `composer install` échoue ou Laravel affiche une erreur de pilote de base de données.

### 3. Récupérer le projet

Placer le projet dans le dossier `htdocs` de XAMPP :

```bash
cd C:\xampp\htdocs
git clone <adresse-du-depot> carnet-vaccination
cd carnet-vaccination
```

Les commandes suivantes se lancent toutes depuis ce dossier.

### 4. Installer les dépendances

```bash
composer install
```

Cette commande crée le dossier `vendor/`, qui contient Laravel. Elle prend quelques minutes la première fois, car le dossier n'est pas stocké sur GitHub.

### 5. Créer le fichier de configuration

```bash
copy .env.example .env
php artisan key:generate
```

La première commande crée le fichier `.env`, qui contient les réglages propres à l'ordinateur (base de données, mode de débogage). Il n'est jamais envoyé sur GitHub. La seconde génère la clé qui sert à chiffrer les sessions.

### 6. Préparer la base de données

1. Ouvrir le panneau de contrôle XAMPP et cliquer sur Start à côté de MySQL. Apache n'est pas nécessaire, car Laravel a son propre serveur.
2. Ouvrir `http://localhost/phpmyadmin` dans le navigateur.
3. Cliquer sur Nouvelle base de données, saisir `carnet_vaccination`, choisir l'interclassement `utf8mb4_general_ci`, puis valider.
4. Ouvrir le fichier `.env` et vérifier que ces lignes sont présentes. Avec XAMPP, l'utilisateur est `root` et le mot de passe reste vide :

```
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=carnet_vaccination
DB_USERNAME=root
DB_PASSWORD=
```

### 7. Créer les tables et charger les données

```bash
php artisan migrate
php artisan db:seed
```

La commande `migrate` crée les tables dans la base. La commande `db:seed` y ajoute le calendrier vaccinal tunisien, les trois comptes de démonstration et deux enfants d'exemple. Dans phpMyAdmin, la base `carnet_vaccination` doit alors contenir les tables `users`, `enfants`, `vaccins`, `vaccinations` et `patients`.

### 8. Lancer l'application

```bash
php artisan serve
```

Ouvrir `http://127.0.0.1:8000` dans le navigateur. Le terminal doit rester ouvert tant que le site est utilisé. `Ctrl + C` arrête le serveur.

Aux lancements suivants, seules deux étapes sont nécessaires : démarrer MySQL dans XAMPP, puis lancer `php artisan serve`.

### Problèmes fréquents

| Message ou symptôme | Cause probable | Solution |
|---|---|---|
| `could not find driver` | extension `pdo_mysql` désactivée | reprendre l'étape 2, puis relancer le terminal |
| `Connection refused` ou `Access denied` | MySQL arrêté, ou réglages `.env` incorrects | démarrer MySQL dans XAMPP et revoir l'étape 6 |
| `Unknown database` | la base n'existe pas | la créer dans phpMyAdmin (étape 6) |
| `No application encryption key` | clé non générée | `php artisan key:generate` |
| `Failed to open stream: vendor/autoload.php` | dépendances absentes | `composer install` |
| Page ancienne ou erreur après une modification | cache de Laravel | `php artisan optimize:clear` |
| Port 8000 déjà utilisé | un autre serveur tourne | `php artisan serve --port=8001` |

Pour repartir d'une base vide avec les données de démonstration : `php artisan migrate:fresh --seed`. Cette commande efface toutes les données saisies.

## Comptes de démonstration

Mot de passe commun : `demo1234`.

| Rôle | E-mail |
|---|---|
| Parent | parent@demo.tn |
| Infirmier | infirmier@demo.tn |
| Médecin | medecin@demo.tn |

Deux enfants de démonstration existent : Lina (code `CV-LINA20`, déjà dans la liste du médecin) et Yassine (code `CV-YAS007`, à ajouter pendant la démonstration).

Des boutons « Démonstration » remplissent les formulaires d'un clic. Ils apparaissent seulement si `APP_DEBUG=true` dans `.env`.

## Parcours de démonstration

1. Se connecter en parent et noter le code d'un enfant.
2. Se connecter en infirmier, saisir le code, puis enregistrer un vaccin.
3. Se connecter en médecin, ajouter Yassine avec le code `CV-YAS007`, puis ouvrir son carnet en lecture seule.
4. Exporter le carnet en PDF.

## Sécurité

- Mots de passe hachés avec `Hash::make`.
- Jeton CSRF (`@csrf`) sur tous les formulaires.
- Requêtes SQL générées par Eloquent, ce qui évite l'injection SQL.
- Affichage échappé par Blade avec `{{ }}`, ce qui bloque le XSS.
- Validation des données côté serveur.
- Régénération de la session à la connexion.
- Contrôle d'accès par rôle côté serveur, avec réponse 403 en cas d'accès interdit.
- Code enfant de 6 caractères aléatoires, soit environ 1 milliard de combinaisons, utilisé dans les adresses à la place de l'identifiant numérique.
- Recherche par code limitée à 20 essais par minute.
- Le fichier `.env` n'est pas versionné.

| Rôle | Droits |
|---|---|
| Parent | ses propres enfants : ajout, modification, suppression, consultation, export PDF |
| Infirmier | ouverture d'un carnet par code, enregistrement, modification et suppression des vaccinations |
| Médecin | consultation des carnets de ses patients, ajout et retrait d'un patient par code |

## Structure du code

| Dossier ou fichier | Contenu |
|---|---|
| `routes/web.php` | routes de l'application |
| `app/Http/Controllers/` | authentification, enfants, patients, vaccinations |
| `app/Models/` | `Enfant`, `Vaccin`, `Vaccination` |
| `database/migrations/` | structure de la base |
| `database/seeders/` | calendrier vaccinal et comptes de démonstration |
| `resources/views/` | pages Blade |
| `public/vendor/bootstrap/` | Bootstrap en local |
| `public/css/carnet.css` | thème visuel |

## Limites connues

- Le calendrier suit le calendrier national tunisien (version de février 2026) pour les enfants de 0 à 6 ans. Il a été reconstitué à partir de sites de santé tunisiens et doit être comparé au document officiel du ministère de la Santé. Les rappels de 12 ans (dT, polio orale, HPV pour les filles) et de 18 ans ne sont pas inclus.
- Les rôles infirmier et médecin se choisissent librement à l'inscription. Une version réelle demanderait une validation par un administrateur.
- Les âges des vaccins se modifient dans `database/seeders/DatabaseSeeder.php`.

## Dépôt GitHub

Ne pas envoyer `.env` ni le dossier `vendor/` : le fichier `.gitignore` fourni par Laravel les exclut déjà. Commandes pour le premier envoi :

```bash
git init
git add .
git commit -m "Version initiale de CarnetVax"
git branch -M main
git remote add origin https://github.com/<utilisateur>/<depot>.git
git push -u origin main
```
