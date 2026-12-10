# AATW – Projet 6 : plateforme de génération et gestion de QR codes

Projet web IFRI 2025 (groupe de 10). Stack : **Laravel 13 (PHP 8.3+) + MySQL**.

## Fonctionnalités
- Génération de QR codes (URL, texte, vCard, WiFi, e-mail) et personnalisation
- Quota de scans par QR code, avec statut ACTIF / INACTIF / EXPIRE
- Historique des scans : période, zone géographique, adresse IP, statut (valide / bloqué)
- Tableau de bord, statistiques, exports CSV et PDF
- Comptes utilisateurs (inscription, connexion, rôles UTILISATEUR / ADMIN)
- Supervision administrateur en lecture seule, suppression confirmée des QR par leur propriétaire
- Vérification e-mail facultative (désactivée par défaut) ; voir [documentation QR Studio](docs/QR-STUDIO.md)

## Prérequis
PHP 8.3 ou plus, Composer, MySQL 8, Node.js + npm, Git. Sous Windows, **Laragon** fournit tout sauf Node.js.
Laragon doit être démarré (MySQL activé) avant de travailler.

## Installation
```bash
git clone https://github.com/issaridwane29-spec/AATW-projet6.git
cd AATW-projet6
git checkout develop
composer install
copy .env.example .env        # Linux/Mac : cp .env.example .env
php artisan key:generate
npm install
npm run build                 # nécessaire pour la page d'accueil (@vite)
php artisan migrate           # répondre "yes" si Laravel propose de créer la base qr_platform
# Avant la ligne suivante : renseigner ADMIN_PASSWORD dans .env (voir plus bas)
php artisan db:seed --class=AdminSeeder
php artisan serve
```
Le site est alors sur http://127.0.0.1:8000.

Le fichier `.env` (mots de passe) n'est **jamais** envoyé sur GitHub : chacun a le sien. La base doit être
MySQL : le trigger de quota ne fonctionne pas sous SQLite.

**Compte administrateur** : il n'y a pas de mot de passe par défaut. Avant de lancer le seeder, ouvrez votre
`.env` et renseignez :
```
ADMIN_EMAIL=admin@example.com
ADMIN_NAME=Administrateur
ADMIN_PASSWORD=choisissez-un-mot-de-passe-solide
```
Puis `php artisan config:clear` et `php artisan db:seed --class=AdminSeeder`. Si `ADMIN_PASSWORD` est vide,
le seeder s'arrête avec un message d'erreur. Ces valeurs restent dans votre `.env` et ne sont jamais commitées.

## Organisation Git
- `main` : version stable, mise à jour uniquement depuis `develop` aux dates de livraison
- `develop` : intégration, **toutes les pull requests visent `develop`**
- `feature/<nom>` : une branche par fonctionnalité
- Détails dans [CONTRIBUTING.md](CONTRIBUTING.md)

## Documentation
Les diagrammes UML (cas d'utilisation, classes, MCD) sont dans le dossier `Analyse UML/`.
