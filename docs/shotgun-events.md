# Calendrier automatique Shotgun

La collecte lit les pages publiques de The Red Night et Cœur Meurtri, puis publie
les données validées dans `data/events.json`. Le site lit ce fichier localement
pour ses cartes événements, ses archives et le prochain événement de l’accueil.
Les liens et agendas Shotgun intégrés permettent aussi de consulter la source.

## Collecte Basic anonyme et coût

Le transport utilise le mode Basic anonyme de Jina Reader. Les pages des
organisateurs sont lues en Markdown. Les fiches événements sont lues en texte,
en ciblant leur élément `script[type="application/ld+json"]` avec
`X-Target-Selector`. Chaque requête porte `X-Cache-Tolerance: 0` pour demander
une lecture fraîche. Le collecteur choisit les formats de réponse sans imposer
de moteur via `X-Engine` et sans transmettre d’en-tête `Authorization`.

Jina décrit l’usage Basic de Reader comme gratuit et invite à utiliser son API
en production. Les appels sans clé restent soumis à une limite annoncée de
20 requêtes par minute par adresse IP, vérifiée le 14 décembre 2026.
[FAQ et quotas Reader](https://jina.ai/reader/),
[README officiel de Reader](https://github.com/jina-ai/reader/blob/main/README.md).

Le workflow s’exécute sur `ubuntu-latest`, un runner GitHub standard. GitHub
annonce la gratuité de ces runners pour les dépôts publics. Le job exige
`github.event.repository.visibility == 'public'` et n’ajoute aucun stockage de
cache ou d’artefacts Actions. Le fonctionnement retenu ajoute donc 0 € avec ce
dépôt public et ce transport anonyme.
[Facturation GitHub Actions](https://docs.github.com/en/billing/concepts/product-billing/github-actions).

Le workflow ne transmet aucun secret Jina. L’ancien secret
`JINA_API_KEY` a été retiré des paramètres du dépôt lors de la mise en service
gratuite. Une demande d’authentification, une nouvelle offre incompatible,
un quota atteint ou une source bloquée fait échouer la collecte et conserve le
calendrier précédent. Aucun repli payant n’est prévu dans le programme.

## Activation et essais

La synchronisation est activée sur DFR. La première publication du bot et le
fichier effectivement servi par Hostinger ont été vérifiés le 14 décembre 2026.
Les deux pages organisateur n’annonçaient aucune prochaine date lors de ce passage.

La variable de dépôt GitHub Actions `SHOTGUN_SYNC_ENABLED` doit recevoir la
valeur exacte `true` pour activer les publications. Une valeur absente ou
différente laisse les exécutions planifiées et les push exécuter les tests.
Les essais manuels restent disponibles avec la variable désactivée, tant que
le dépôt est public.

Dans Actions, ouvrir « Synchronisation des événements Shotgun », puis « Run
workflow ». L’option `publish` est décochée par défaut. Ce mode lance une
collecte fraîche en simulation, avec `--dry-run`, sans écrire le JSON ni créer
de commit. L’option facultative `check_reference` lit une archive publique de
référence pour vérifier le transport et le décodage complet d’une fiche JSON-LD,
même en l’absence de prochaine date. Ce contrôle supplémentaire ne publie pas
l’archive et ne s’exécute pas lors des passages planifiés. La recette de mise en service
consigne les essais et leurs limites.
[Recette de mise en service](audit-2026-12-14/shotgun.md).

| Déclenchement | Activation | Résultat dans le dépôt public |
| --- | --- | --- |
| Planification ou push | Variable absente ou différente de `true` | Tests du collecteur et du calendrier |
| Planification ou push | Variable `true` | Tests, collecte fraîche et publication si changement |
| Manuel avec `publish` décoché | Toute valeur | Tests et collecte fraîche en simulation |
| Manuel avec `publish` coché | Variable absente ou différente de `true` | Tests et collecte fraîche en simulation |
| Manuel avec `publish` coché | Variable `true` | Tests, collecte fraîche et publication si changement |

## Fréquence et publication

Le workflow `.github/workflows/shotgun-events.yml` est planifié toutes les six
heures, à la minute 41, en UTC. Les modifications du collecteur, du lecteur de
flux ou de ce workflow déclenchent également une exécution sur `main`.
Les conditions d’activation ci-dessus déterminent les opérations exécutées.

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
collecteur et du calendrier. Le jeton temporaire `GITHUB_TOKEN` donne le droit
`contents: write` au seul job de synchronisation. Les commandes Git ne préparent
et ne committent que `data/events.json`. Le groupe de concurrence empêche deux
collectes de ce workflow de tourner en même temps.
[Permissions du jeton GitHub](https://docs.github.com/en/actions/tutorials/authenticate-with-github_token),
[concurrence des exécutions](https://docs.github.com/en/actions/how-tos/write-workflows/choose-when-workflows-run/control-workflow-concurrency).

Si les événements sont identiques, le fichier et sa date `generated_at` sont
conservés, et aucun commit n’est créé. La première collecte réussie en mode
publication crée le fichier même si les deux organisateurs n’ont aucun
événement à venir. Le commit de données suit ensuite le circuit de publication
Git vers Hostinger. La recette doit vérifier que ce commit du bot arrive bien
sur l’hébergement et que le JSON public correspond à celui de `main`.

Si `main` avance entre la collecte et le push, le workflow récupère la nouvelle
version et tente de rejouer son commit de données dessus. Un conflit arrête
l’exécution. Après un rebase réussi, les tests et la collecte sont relancés avant
une seconde tentative de push. Le workflow utilise des push ordinaires et
s’arrête après deux refus. Les fichiers sources modifiés en parallèle sont
conservés par cette intégration Git.

## Données conservées et corrections

Les organisateurs autorisés correspondent aux URL Shotgun de
`model/projects.php`. Le document généré contient `schema_version: 1`, une date
`generated_at` avec fuseau et la liste `events`. L’URL canonique d’une fiche
Shotgun identifie l’événement. La collecte découvre les prochaines dates et
relit les événements actifs, futurs ou terminés depuis moins de sept jours pour
détecter les corrections.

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

Le collecteur espace ses appels de 3,2 secondes et limite chaque collecte à
40 requêtes, comprenant les deux pages d’organisateurs et les fiches événements.
L’exécution s’arrête si ce plafond est insuffisant. Les IP partagées des runners
peuvent aussi rencontrer le quota anonyme. La dépendance à la structure des pages
et aux données structurées reste à surveiller. Une première exécution en échec
est [relancée automatiquement une seule fois après deux minutes](actions-retry.md).
Si la seconde tentative échoue également, le diagnostic reste à examiner dans
Actions ; le calendrier précédent est conservé.

## Vérification et reprise

Depuis la racine du dépôt, avec PHP CLI et les extensions cURL, ctype et JSON,
exécuter les contrôles puis une simulation. Les tests utilisent un transport
simulé. La simulation réseau utilise le même transport Basic anonyme que la
publication.

```bash
php scripts/shotgun/tests.php
php scripts/tests-events.php
php scripts/shotgun/sync.php --output=data/events.json --dry-run
```

La publication locale du JSON se fait avec la même commande sans `--dry-run`.
Les codes de sortie sont 0 pour une collecte réussie, une absence de changement
ou une simulation réussie, 1 pour un échec de collecte ou de validation, et 2
pour des options invalides.

Pour un essai manuel, contrôler la sortie `mode: dry-run`, `written: false`,
`source_mode: anonymous_fresh` et le résultat de lecture des sources. Le mode
de transport déclaré décrit la requête effectuée. La validation des identités,
des sections et des champs
reçus vérifie que la réponse est exploitable. L’absence de date à venir ne
prouve pas à elle seule le bon fonctionnement de l’import d’une nouvelle fiche.

Après une publication, comparer les événements et le JSON de `main` avec le site
public. Une date `generated_at` ancienne peut correspondre à un calendrier
inchangé. Le résultat des exécutions GitHub permet de distinguer cette situation
d’une collecte en échec.

En cas d’erreur persistante, conserver `data/events.json`, consulter la cause
dans les journaux du workflow et corriger le parseur ou la configuration
concernée. Les tests existants doivent passer avant une nouvelle collecte.
Une correction éditoriale urgente peut toujours être faite dans
`model/events.php`, avec contrôle de la fusion lorsque le même événement est
présent dans le flux automatique. Les choix de déploiement et les sauvegardes
sont décrits dans [la documentation de publication](deploiement.md).
