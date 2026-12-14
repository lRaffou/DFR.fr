# Calendrier automatique Shotgun

La collecte lit les pages publiques de The Red Night et Cœur Meurtri, puis publie
les données validées dans `data/events.json`. Le site lit ce fichier localement
pour ses cartes événements, ses archives et le prochain événement de l’accueil.
Les liens et agendas Shotgun intégrés permettent aussi de consulter la source.

Les organisateurs autorisés correspondent aux URL Shotgun de `model/projects.php`.
Le collecteur passe par Jina Reader pour récupérer le HTML public, avec
`X-Respond-With: html`, `X-Return-Format: html`, `X-Engine: browser` et
`X-Cache-Tolerance: 0`, puis lit les données structurées des fiches événements.
Cette collecte utilise des URL publiques, accessibles sans connexion au
Smartboard, clé d’API privée Shotgun ou cookie de session. Une clé Jina Reader
valide est nécessaire pour demander le HTML frais au moteur de rendu. Une réponse
anonyme issue du cache ne suffit pas à valider cette fraîcheur. La clé doit être
enregistrée dans le secret GitHub Actions `JINA_API_KEY`, depuis les paramètres
du dépôt, puis transmise aux seules étapes de collecte. Elle n’est pas à ajouter
au dépôt ou aux journaux. Le fournisseur documente les formats de réponse et les
conditions d’accès. [Jina Reader](https://jina.ai/reader/).

## Activation et offre Jina

La publication automatique est désactivée par défaut. Avant son activation,
confirmer que l’offre Jina retenue autorise l’utilisation prévue pour DFR.
Les crédits gratuits présentés par Jina sont associés à une utilisation non
commerciale, indiquée CC-BY-NC. Ils constituent un volume de crédits limité,
auquel s’ajoutent les quotas du fournisseur. La compatibilité de cette offre
avec l’exploitation du label doit donc être confirmée avant de la retenir.
Les conditions du compte et de l’offre s’examinent au moment de ce choix.
[Offres et conditions affichées par Jina Reader](https://jina.ai/reader/).

Vérification du 14 décembre 2026 : le pack Standard de l’API hébergée est adapté
à ce volume. La grille affiche 50 USD pour un milliard de tokens. Le devis en
euros présenté pour le compte affiche 47,50 EUR avant calcul des taxes, qui
nécessite l’adresse de facturation. C’est une recharge de crédits, pas un
abonnement mensuel de ce montant. Le Premium de 11 milliards à 500 USD n’est
pas nécessaire pour la cadence prévue. La FAQ commerciale confirme que l’API
hébergée ne demande pas de licence On-Prem distincte, son usage commercial étant
couvert par les conditions du service avec inscription et paiement.
[Tarifs](https://jina.ai/reader/#pricing),
[FAQ commerciale](https://jina.ai/contact-sales/).

Le gratuit commercial reste non confirmé : les annonces générales de Reader
gratuit en production ne lèvent pas explicitement la restriction non commerciale
de la carte des crédits gratuits. La publication reste désactivée. Aucun pack
n’a été acheté dans le cadre de cette vérification.

L’historique Jina mesure 324 514 tokens pour les deux appels Reader de l’essai.
À quatre passages par jour sur trente jours, le même volume HTML représenterait
38 941 680 tokens, soit environ 1,85 EUR de crédits au prix du devis, avant taxes.
C’est une consommation estimée : les fiches événements supplémentaires, les
relances et les variations de HTML augmentent ce montant. Le paiement initial
reste celui du pack. La durée de validité du solde acheté n’est pas confirmée.

Pour un essai autorisé, enregistrer la clé dans le secret Actions
`JINA_API_KEY`. Un essai manuel avec l’option `publish` décochée vérifie la
collecte fraîche en mode `--dry-run`. L’essai échoue si la clé est absente, afin
de distinguer ce contrôle d’une lecture du cache anonyme.

La clé d’essai est configurée. L’essai authentifié du 14 décembre 2026 réussit
avec deux pages lues, aucune date à venir et aucune écriture du flux.
La [recette de mise en service](audit-2026-12-14/shotgun.md) conserve le résultat
du workflow et ses limites.

La variable de dépôt GitHub Actions `SHOTGUN_SYNC_ENABLED` doit ensuite recevoir
la valeur exacte `true` pour activer les publications. Une valeur absente ou
différente laisse les exécutions planifiées et les push exécuter les tests.
Les essais manuels restent disponibles avec la variable désactivée.

| Déclenchement | Activation | Résultat |
| --- | --- | --- |
| Planification ou push | Variable absente ou différente de `true` | Tests du collecteur et du calendrier |
| Planification ou push | Variable `true` | Tests, collecte fraîche et publication si changement |
| Manuel avec `publish` décoché | Toute valeur | Tests et collecte fraîche en simulation |
| Manuel avec `publish` coché | Variable absente ou différente de `true` | Tests et collecte fraîche en simulation |
| Manuel avec `publish` coché | Variable `true` | Tests, collecte fraîche et publication si changement |

## Fréquence et publication

Le workflow `.github/workflows/shotgun-events.yml` est planifié toutes les six
heures, à la minute 41, en UTC. Il peut aussi être lancé depuis l’onglet Actions
de GitHub avec « Run workflow ». L’option `publish` est décochée par défaut.
Les modifications du collecteur, du lecteur de flux ou de ce workflow
déclenchent également une exécution sur `main`. La collecte planifiée et sa
publication suivent la condition d’activation décrite plus haut.

| Fuseau | Heures prévues |
| --- | --- |
| UTC | 00 h 41, 06 h 41, 12 h 41, 18 h 41 |
| Paris en hiver, UTC+1 | 01 h 41, 07 h 41, 13 h 41, 19 h 41 |
| Paris en été, UTC+2 | 02 h 41, 08 h 41, 14 h 41, 20 h 41 |

GitHub peut retarder une exécution planifiée pendant les périodes de charge.
Dans un dépôt public, GitHub désactive les workflows planifiés après 60 jours
sans activité dans le dépôt. Leur état se vérifie dans Actions, où ils peuvent
être réactivés. [Planification GitHub Actions](https://docs.github.com/en/actions/reference/workflows-and-actions/events-that-trigger-workflows#schedule).

Chaque exécution récupère la version actuelle de `main` et lance les tests du
collecteur et du calendrier. Les conditions du tableau déterminent ensuite la
collecte, sa simulation ou sa publication. Le jeton temporaire
`GITHUB_TOKEN` donne le droit `contents: write` au seul job de synchronisation.
Les commandes Git ne préparent et ne committent que `data/events.json`.
Les tests et les étapes Git n’héritent pas de `JINA_API_KEY`.
Le groupe de concurrence empêche deux collectes de ce workflow de tourner en
même temps. [Permissions du jeton GitHub](https://docs.github.com/en/actions/tutorials/authenticate-with-github_token),
[concurrence des exécutions](https://docs.github.com/en/actions/how-tos/write-workflows/choose-when-workflows-run/control-workflow-concurrency).

Si les événements sont identiques, le fichier et sa date `generated_at` sont
conservés, et aucun commit n’est créé. La première collecte réussie crée le
fichier même si les deux organisateurs n’ont aucun événement à venir.
Le commit de données suit ensuite le circuit de publication Git vers Hostinger.
La recette de mise en service doit vérifier que ce commit du bot arrive bien sur
l’hébergement et que le JSON public correspond à celui de `main`.

Si `main` avance entre la collecte et le push, le workflow récupère la nouvelle
version et tente de rejouer son commit de données dessus. Un conflit arrête
l’exécution. Après un rebase réussi, les tests et la collecte sont relancés avant
une seconde tentative de push. Le workflow utilise des push ordinaires et
s’arrête après deux refus. Les fichiers sources modifiés en parallèle sont
conservés par cette intégration Git.

## Données conservées et corrections

Le document contient `schema_version: 1`, une date `generated_at` avec fuseau et
la liste `events`. L’URL canonique d’une fiche Shotgun identifie l’événement.
La collecte découvre les prochaines dates et relit les événements actifs,
futurs ou terminés depuis moins de sept jours pour détecter les corrections.

Les statuts reconnus sont `scheduled`, `cancelled`, `postponed` et `rescheduled`.
Les changements de date, de lieu et de statut sont transmis au calendrier.
Les textes, images et médias éditoriaux des archives DFR sont conservés par la
fusion avec `model/events.php`. Une absence dans la liste des prochaines dates
ne supprime pas une archive déjà connue. Les dates de fin permettent au site de
classer automatiquement les événements passés.

Le fichier est écrit sous verrou, dans un fichier temporaire, puis remplacé
atomiquement après validation. Une source incomplète, une page de contrôle
d’accès, un quota atteint ou des données invalides arrêtent la collecte et
laissent le fichier précédent disponible. Le lecteur du site garde le dernier
flux valide sans expiration arbitraire. Si le fichier est absent ou invalide,
les événements éditoriaux restent disponibles.

Jina Reader annonce une limite anonyme de 20 requêtes par minute par adresse IP,
vérifiée le 14 décembre 2026. Les réponses HTML fraîches exigent la clé configurée
pour le moteur de rendu, avec les quotas correspondant au compte. Le collecteur
espace ses appels de 3,2 secondes et limite chaque collecte à 40 requêtes,
comprenant les deux pages d’organisateurs et les fiches événements. L’exécution
s’arrête si ce plafond est insuffisant. Les refus d’authentification, les quotas
du fournisseur et la durée maximale de l’exécution sont traités comme des
échecs de collecte, avec conservation du calendrier publié.
La dépendance à la structure HTML publique et aux données structurées des
fiches reste à surveiller. Une erreur de collecte doit être examinée dans
Actions avant une relance. [Quotas Jina Reader](https://jina.ai/reader/).

## Vérification et reprise

Depuis la racine du dépôt, avec PHP CLI et les extensions cURL, DOM et JSON,
exécuter les contrôles puis une simulation. Pour la publication ou une
vérification de fraîcheur, la variable d’environnement `JINA_API_KEY` doit être
fournie par un environnement privé autorisé. Les tests utilisent un transport
simulé.

```bash
php scripts/shotgun/tests.php
php scripts/tests-events.php
php scripts/shotgun/sync.php --output=data/events.json --dry-run
```

Sans clé, `--dry-run` peut lire les réponses anonymes en cache avec une tolérance
d’une heure. Sa sortie indique `source_mode: anonymous_cache`. Ce mode permet de
diagnostiquer le parseur et ne valide pas la fraîcheur des dates. La publication
locale du JSON se fait avec la même commande sans `--dry-run`, avec la clé.
Les codes de sortie sont 0 pour une collecte réussie, une absence de changement
ou une simulation réussie, 1 pour un échec de collecte ou de validation, et 2
pour des options invalides.

Après une exécution, vérifier son résultat dans Actions, puis comparer les
événements et le JSON de `main` avec le site public. Une date `generated_at`
ancienne peut correspondre à un calendrier inchangé. Le résultat des exécutions
GitHub permet de distinguer cette situation d’une collecte en échec.

En cas d’erreur persistante, conserver `data/events.json`, consulter la cause
dans les journaux du workflow et corriger le parseur ou la configuration
concernée. Les tests existants doivent passer avant une nouvelle collecte.
Une correction éditoriale urgente peut toujours être faite dans
`model/events.php`, avec contrôle de la fusion lorsque le même événement est
présent dans le flux automatique. Les choix de déploiement et les sauvegardes
sont décrits dans [la documentation de publication](deploiement.md).
