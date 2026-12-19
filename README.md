# DFR.fr

Site de Dao Family Records, label de musique électronique à Toulouse. Les pages sont rendues en PHP, avec des modèles de contenu et du JavaScript pour les lecteurs, les fiches artistes et le contact.

## Démarrer en local

Utiliser PHP 8.1 ou supérieur. L’extension cURL est nécessaire aux synchronisations Spotify et Shotgun. Node.js sert uniquement à contrôler la syntaxe JavaScript. Le site se lance sans installation de paquets.

Depuis la racine du dépôt, lancer la commande suivante, puis ouvrir [la version locale](http://127.0.0.1:8000/).

```sh
php -S 127.0.0.1:8000 -t .
```

Le serveur PHP de développement ne lit pas `.htaccess`. Vérifier les redirections, les protections HTTP et les pages inconnues sous Apache ou directement sur Hostinger après publication. La page d’erreur reste consultable localement à `/controller/404.php`.

## Où intervenir

| Besoin | Sources |
| --- | --- |
| Contenu et coordonnées du label | `model/site.php` |
| Artistes, biographies, cadrages, réseaux | `model/artists.php` |
| Sorties éditoriales et fusion Spotify | `model/releases.seed.php`, `model/release-catalogue.php`, `model/releases.php` |
| Filtres et pagination des sorties | `model/catalogue-filters.php`, `controller/album.php`, `view/viewAlbum.php` |
| Éditions des événements et concepts | `model/events.php`, `model/projects.php`, `model/event-calendar.php`, `model/events-feed.php` |
| Sélection vidéo | `model/videos.php` |
| Routes et métadonnées | `index.php`, `controller/`, `model/seo.php` |
| Gabarits et éléments partagés | `view/`, `components/` |
| Styles communs et styles par page | `css/style.css`, puis fichiers CSS spécialisés |
| Lecteurs, fiches et e-mail | `js/script.js`, `js/scriptArtist.js`, `js/contact.js` |

Les URL de fiches artistes restent partageables sous `/controller/artiste.php?artiste=SLUG`. Les liens du site les ouvrent dans la fiche intégrée à la page. Les paramètres utiles du catalogue sont `artiste`, `collaborations=1` et `page`.

## Vérifier les changements

Exécuter les contrôles métier concernés et la syntaxe des fichiers modifiés.

```sh
php scripts/tests-events.php
php scripts/shotgun/tests.php
php scripts/spotify/tests.php
php scripts/tests-status.php
node --check js/script.js
node --check js/scriptArtist.js
node --check js/contact.js
node scripts/tests-workflow-retry.mjs
```

Pour un fichier PHP, utiliser `php -l CHEMIN`. Pour les parcours, vérifier la navigation, la fiche depuis l’accueil et Booking, le partage, les lecteurs, le contact imbriqué, Précédent/Suivant et les vues mobiles. Le Patron-Web v1.3.0 est la référence de la [revue du 14 décembre 2026](docs/audit-2026-12-14/rapport.md).

La [refonte visuelle du 19 décembre 2026](docs/refonte-visuelle.md) suit Patron-Web 1.4.0 et regroupe les choix graphiques, les comparaisons avant et après ainsi que les résultats des parcours.

## Données automatiques et services externes

La playlist et le catalogue Spotify sont synchronisés quotidiennement par le serveur. La [procédure Spotify](docs/spotify-playlist.md) décrit les commandes, les quotas, les exclusions et la reconnexion du compte. Les secrets restent dans le dossier privé `.dfr-spotify`, voisin de `public_html` sur Hostinger.

`data/releases.json` est généré en production et ignoré par Git. Une installation locale sans ce fichier utilise les sorties éditoriales de départ. Conserver le JSON du serveur lors des déploiements et retours de version.

Les cartes événements, leurs archives et le prochain événement de l’accueil partagent `dfrEvents()`. Cette fonction fusionne les éditions éditoriales de `model/events.php` avec le flux Shotgun `data/events.json`, lorsqu’il existe et est valide. Les deux agendas intégrés restent disponibles. Aucun appel de collecte ne ralentit le chargement d’une page.

Le [collecteur Shotgun](docs/shotgun-events.md) utilise les pages publiques de The Red Night et Cœur Meurtri via le mode basique gratuit de Jina Reader, sans clé API ni accès organisateur Shotgun. Il vérifie les sources, les dates, les lieux, les affiches et les statuts, et conserve les données précédentes en cas d’erreur. Le workflow prévoit une collecte toutes les six heures sur un runner standard du dépôt public GitHub. Il ne transmet aucun secret Jina et n’utilise aucun crédit de compte. La variable GitHub `SHOTGUN_SYNC_ENABLED=true` autorise les publications. Le mode d’essai permet de vérifier la collecte fraîche sans publier de calendrier.

La synchronisation Shotgun est activée. Son premier flux a été publié automatiquement et vérifié sur Hostinger le 14 décembre 2026. `data/events.json` est versionné par le bot GitHub, contrairement au catalogue Spotify généré directement sur le serveur. La [recette](docs/audit-2026-12-14/shotgun.md) conserve les preuves et les limites du service gratuit.

## Surveillance et incidents

Le workflow [Surveillance du site DFR](.github/workflows/site-health.yml) contrôle les sept pages publiques et la fraîcheur du catalogue toutes les six heures, à la minute 17 UTC. Il passe en échec si une page ne répond pas 200, si le JSON est invalide ou si sa publication remonte à plus de 36 heures. Il peut aussi être lancé depuis GitHub Actions. Les notifications de ses échecs suivent les préférences GitHub du compte. GitHub peut retarder une exécution planifiée et désactive les planifications des dépôts publics sans activité pendant 60 jours. [Règles GitHub Actions](https://docs.github.com/en/actions/reference/workflows-and-actions/events-that-trigger-workflows#schedule).

La même commande fonctionne localement sur un JSON téléchargé et sur Hostinger avec le dernier succès privé Spotify.

```sh
php scripts/status.php
php scripts/status.php --catalogue-file=/CHEMIN/releases.json --max-age-hours=36
```

Les codes de sortie sont 0 pour les contrôles réussis, 1 pour un retard ou une erreur et 2 pour une option invalide. Sur Hostinger, le script retrouve le dossier privé automatiquement. Ailleurs, `--state-dir=/CHEMIN/PRIVE` permet de vérifier aussi `last-success.json`. Le workflow GitHub contrôle les données publiques et indique `not_checked` pour cet état privé.

Lors d’une alerte, lire la sortie du workflow et celle de la tâche cron Hostinger. Vérifier la dernière publication du catalogue, le dernier succès privé, une éventuelle pause Spotify et l’autorisation du compte. Les fichiers de diagnostic restent privés. Les retards dus à un quota ne doivent pas déclencher des appels Spotify répétés.

Les échecs de Shotgun et de la surveillance du site déclenchent une seule relance automatique après deux minutes, avec un maximum de deux tentatives dans le cycle automatique. Une annulation ou une relance manuelle déjà lancée est respectée. Si la seconde tentative échoue aussi, GitHub conserve l’échec. La [procédure de relance](docs/actions-retry.md) décrit les limites, le test contrôlé et le fonctionnement sans coût supplémentaire dans le dépôt public.

## Publication et reprise

Le dépôt GitHub est relié au déploiement Hostinger. Pousser des commits cohérents sur `main`, puis contrôler le site réellement servi, ses ressources et les données générées. Les [notes de publication](docs/deploiement.md) conservent l’historique de l’installation et des sauvegardes.

Pour annuler un lot, utiliser `git revert` sur son commit, vérifier le résultat et pousser le nouveau commit. Les sauvegardes et un exercice de restauration Hostinger restent à vérifier dans le compte d’hébergement.

Le contact public est `Daofamilyrecords@gmail.com`. La gestion du site est assurée par Thao. Son identité complète d’éditeur et le statut de DFR doivent être confirmés pour finaliser les mentions légales. La page Informations et confidentialité présente les coordonnées connues et les services tiers utilisés.
