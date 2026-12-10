# QR Studio V2.1 — contribution frontend et intégration

Branche : `feature/frontend-integration` sur le fork `NolwenBKR/AATW-projet6`, base collective `develop` au commit `d908cbf`. L'archive n'est plus nécessaire : le code se trouve dans Git.

## Installation locale

Prérequis : PHP compatible avec composer.lock (8.3+ ; extensions GD, mbstring, PDO MySQL, XML, curl, zip), Composer, MySQL 8, Git. Node compatible Vite 8 et npm pour les ressources Vite originales. Les pages QR Studio utilisent directement public/css et public/js.

```bash
git clone --branch feature/frontend-integration https://github.com/NolwenBKR/AATW-projet6.git
cd AATW-projet6
composer install
composer check-platform-reqs
test -f .env || cp .env.example .env
```

Créer une base MySQL de développement et configurer DB_CONNECTION=mysql, DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME et DB_PASSWORD dans .env. Ne pas utiliser SQLite. Si MySQL refuse CREATE TRIGGER avec l'erreur 1419, sur un serveur local uniquement un administrateur peut relever temporairement log_bin_trust_function_creators, exécuter les migrations, puis restaurer immédiatement sa valeur précédente (ne pas accorder SUPER à l'utilisateur applicatif). Définir APP_URL=http://127.0.0.1:8000 et conserver une APP_KEY existante. Si APP_KEY est vide, exécuter `php artisan key:generate`.

```bash
php artisan config:clear
php artisan migrate
php artisan serve
```

Ouvrir http://127.0.0.1:8000 et créer un compte utilisateur. Pour un compte administrateur, configurer ADMIN_EMAIL, ADMIN_NAME, ADMIN_PASSWORD dans .env puis `php artisan db:seed --class=AdminSeeder`. Le mail de développement est enregistré dans les logs si MAIL_MAILER=log. Pour scanner depuis un téléphone, configurer APP_URL avec l'adresse LAN de l'ordinateur et servir sur 0.0.0.0 uniquement sur un réseau de confiance. Ne jamais versionner .env.

## Fonctionnalités

- Accueil, authentification et navigation responsive avec vues Blade.
- Bibliothèque de QR codes, création et modification (URL, texte, vCard, Wi-Fi, e-mail).
- Personnalisation de couleurs, modules carrés/arrondis/circulaires, marges et logo ; aperçu de design et téléchargement SVG, PNG, PDF.
- Quotas, activation/désactivation, expiration, historique, filtres, graphiques et exports.
- Vérification des propriétaires et des types de contenus, protection des téléchargements et du contenu Wi-Fi.

## Vérification de l'adresse e-mail

L'inscription donne accès directement au tableau de bord par défaut (`QR_REQUIRE_EMAIL_VERIFICATION=false`). Aucun lien de confirmation n'est alors envoyé et aucune adresse n'est marquée vérifiée artificiellement. Le système de vérification existant reste disponible : pour l'activer, configurer un transport mail opérationnel, définir `QR_REQUIRE_EMAIL_VERIFICATION=true` dans `.env`, puis exécuter `php artisan optimize:clear`. L'espace utilisateur, les téléchargements et l'administration exigent alors une adresse confirmée ; les liens publics de scan restent accessibles. Pour une mise en ligne publique, il est recommandé d'activer la vérification après avoir configuré l'envoi de mails. La réinitialisation du mot de passe reste indépendante et nécessite un service mail pour une utilisation réelle.

## Administration et suppression

La rubrique Administration est accessible aux comptes ADMIN uniquement : consultation paginée des comptes et rôles, supervision des QR et accès aux statistiques globales. La modification des rôles et la suppression des comptes ne sont pas introduites ici ; leur politique doit être définie par l'équipe. Le propriétaire d'un QR peut le supprimer définitivement après confirmation explicite : la suppression entraîne celle de ses scans et de sa personnalisation. Pour conserver l'historique, désactiver le code. Un QR Wi-Fi statique déjà diffusé reste utilisable.

## Géolocalisation facultative

Le contrôleur ScanController utilise ScanLocation, service HTTPS opt-in. Le service GeoIp de l'équipe est conservé mais n'est pas appelé par cette branche. Le choix du fournisseur reste à valider avant fusion.

Par défaut, aucune IP n'est envoyée à un tiers. Si l'équipe approuve ce traitement et dispose d'un compte IPinfo compatible, renseigner QR_IPINFO_TOKEN dans .env. QR_TRUST_CF_COUNTRY=false par défaut ; ne l'activer que si le serveur est exclusivement derrière un proxy Cloudflare de confiance. Pays et ville approximatifs, IP privées non géolocalisées. Ne jamais publier le token.

## Tests

QrStudioTest comporte neuf scénarios : inscription directe, supervision administrateur et accès Wi-Fi, création/édition/isolation, quotas, expiration, Wi-Fi, suppression, validation/formats, géolocalisation simulée et statistiques. Ils nécessitent une base MySQL dédiée dont le nom se termine par _test, préalablement migrée. Le test refuse une autre base. Configurer des identifiants dédiés et vérifier la base avant migration :

```bash
APP_ENV=testing DB_CONNECTION=mysql DB_DATABASE=qr_platform_test php artisan migrate --env=testing
DB_CONNECTION=mysql DB_DATABASE=qr_platform_test php artisan test --filter=QrStudioTest
```

Les 16 points de recette manuelle ont été déclarés réussis par le contributeur sur son poste ; les tests automatisés Laravel/MySQL n'ont pas été exécutés, à sa demande. Les modifications finales (vérification e-mail, suppression, administration et exports) restent à valider sur le poste de développement. Vérifier la création de chaque type, la lecture des différents formats et styles avec et sans logo, la limite exacte des scans, la réactivation après augmentation du quota, la modification du contenu, les filtres, les exports et l'isolation entre utilisateurs. Vérifier également le responsive et les mails.

Les statistiques, l'historique et les exports partagent la même période par défaut (30 jours) et les mêmes filtres ; un préfixe IP est autorisé. Les exports PDF sont limités à 2 000 lignes avec indication explicite ; le CSV conserve le rapport complet.

## Limites et décisions

- Le Wi-Fi est statique et ne peut pas être comptabilisé ni modifié après impression ; le lien court est bloqué pour ne pas exposer le mot de passe.
- L'aperçu avant sauvegarde représente un exemple de design et non le lien final. Tester le QR enregistré avant diffusion.
- Le PDF est raster, le SVG est vectoriel. Le motif carré est recommandé.
- La suppression définitive efface les scans associés ; la désactivation préserve l'historique.
- Les statistiques administrateur reprennent le périmètre global du backend d'origine ; la bibliothèque reste personnelle.
- La vérification e-mail est facultative par configuration ; elle est désactivée par défaut. Valider le choix en équipe avant mise en production.
- Les modifications au suivi des scans, aux statistiques et au trigger MySQL nécessitent la relecture des responsables avant la PR vers develop.

## Mise à jour

Sur le fork, récupérer les corrections avec `git pull --ff-only` depuis la branche feature/frontend-integration. Ne pas fusionner dans main ni dans develop sans validation collective.
