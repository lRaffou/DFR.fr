# Recette du calendrier Shotgun — 14 décembre 2026

La solution retenue après la contrainte de budget est le mode Basic anonyme
gratuit de Reader, sans clé ni crédits, exécuté dans le dépôt GitHub public.
Les essais avec une clé décrits plus bas sont historiques et ne constituent
plus la configuration à exploiter. La [procédure actuelle](../shotgun-events.md)
décrit le transport gratuit et ses garde-fous.

## Périmètre livré

Le collecteur CLI découvre les prochaines dates des deux organisateurs connus,
lit les fiches publiques via Jina Reader et produit un flux validé. Le lecteur
PHP fusionne ce flux avec les archives éditoriales et alimente les cartes et le
prochain rendez-vous de l’accueil. Les pages ne font aucun appel à Jina.

La planification GitHub prévoit un passage toutes les six heures. La variable
`SHOTGUN_SYNC_ENABLED` doit être exactement `true` pour autoriser collecte
automatique et publication. Sans cette activation, les passages automatiques
exécutent seulement les tests et signalent que la publication est désactivée.
Le lancement manuel est un essai sans écriture par défaut.

## Contrôles effectués

- 54 contrôles producteur réussis localement, dont trois lectures conditionnelles
  de captures publiques Shotgun conservées hors Git dans `.deploy`.
- 96 contrôles du calendrier et du consommateur réussis.
- Deux revues indépendantes croisées producteur/consommateur, sans P1/P2 établi.
- Source vide explicite, source incomplète, faux HTTP 200 de contrôle d’accès,
  organisateur inconnu, dates et images invalides vérifiés.
- Déduplication, relecture des événements futurs et des sept derniers jours,
  conservation des archives et du fichier précédent en cas d’erreur vérifiées.
- Verrou, remplacement atomique, simulation sans écriture et passage identique
  sans changement de `generated_at` vérifiés.
- Événement fictif futur ajouté uniquement en local, affiché dans les cartes
  et l’accueil avec le statut « Date modifiée », puis supprimé avant publication.
- Rendu de la carte vérifié à 1280 et 390 px, sans débordement horizontal.
  Affiche chargée en version 640 px sur ordinateur et 360 px sur mobile.
- Absence de débordement vérifiée à 320 px sur événements et accueil.
- Après retrait du fichier fictif, l’accueil ne contient plus l’événement de test.

## Publication du code

Le commit `d9b78d4` est poussé sur `main`. Le premier
[passage GitHub Actions](https://github.com/lRaffou/DFR.fr/actions/runs/49272443238)
réussit et confirme que les étapes de collecte et de publication restent
ignorées tant que la variable d’activation est absente.

Hostinger sert ensuite le nouveau lecteur `model/events-feed.php`. L’accueil et
la page événements répondent HTTP 200, sans événement fictif. Le collecteur CLI
reste inaccessible par HTTP (403). `data/events.json` est absent (404), ce qui
est attendu avant la première collecte publiée. Cette vérification valide la
livraison du code, sans valider le futur déploiement d’un commit de données du bot.

## Historique des essais avec une clé

Le compte d’essai Jina est créé avec le compte Google choisi par le propriétaire.
La clé a été obtenue par l’interface et enregistrée dans le secret Actions
`JINA_API_KEY` du dépôt DFR.fr après la connexion du propriétaire. La confirmation
« Repository secret added » et la présence du nom du secret ont été vérifiées.
Le site public ne contient aucune clé et aucun calendrier fictif.

Les réponses anonymes en cache permettaient de lire les deux pages organisateur
et une édition Red Night. Le test sans cache a montré qu’une clé était nécessaire
pour récupérer le HTML rendu par navigateur.

L’[essai authentifié](https://github.com/lRaffou/DFR.fr/actions/runs/49273015197)
du 14 décembre 2026 à 12 h 12, heure de Paris, réussit sur `f26936a` avec
`publish=false` et la variable d’activation absente. Les 51 contrôles producteur
et les 96 contrôles événements passent sur GitHub. Les deux pages organisateur
sont lues avec le moteur navigateur et le cache désactivé. Elles ne contiennent
aucune date à venir. Le rapport du collecteur est le suivant.

```json
{"mode":"dry-run","requests":2,"events":0,"changed":true,"written":false,"source_mode":"browser_fresh"}
```

`changed=true` indique que le premier fichier serait créé, même pour une liste
vide. `written=false` confirme qu’il ne l’a pas été pendant l’essai. Toutes les
étapes de publication sont ignorées. `main` reste sur `f26936a` après ce passage,
l’accueil et la page événements répondent HTTP 200 et le JSON public reste absent
(404). Aucune publication automatique de données n’est encore validée.

La page tarifaire Jina affiche les crédits gratuits pour une utilisation non
commerciale. La vérification complémentaire retient le pack Standard payant de
l’API hébergée, sans licence On-Prem distincte. La grille affiche 50 USD pour
un milliard de tokens. Le devis du compte affiche 47,50 EUR avant calcul des
taxes. Aucun achat n’est effectué et la publication reste désactivée.
Le droit d’utiliser les crédits gratuits pour l’exploitation DFR reste non
confirmé. L’historique du compte mesure 324 514 tokens sur les deux appels
Reader du test, soit environ 1,85 EUR de consommation mensuelle avant taxes
si le même volume est lu quatre fois par jour pendant trente jours, sans
nouvelle fiche. Ce montant est une estimation de consommation des crédits,
distincte du prépaiement du pack. Voir la procédure pour les sources et limites.
Sources du fournisseur : [offres Reader](https://jina.ai/reader/),
[FAQ commerciale](https://jina.ai/contact-sales/),
[conditions](https://jina.ai/legal/#terms-and-conditions).

`generated_at` indique le dernier changement du flux. Le succès de la dernière
collecte se vérifie dans GitHub Actions. Les annulations et reports reposent sur
les statuts structurés fournis par Shotgun. Les événements terminés depuis plus
de sept jours restent archivés sans nouvelle lecture de leur fiche.

Le propriétaire impose ensuite un budget supplémentaire de 0 EUR. Le mode
authentifié est abandonné au profit du Basic anonyme gratuit. La mise en service
doit encore vérifier le premier commit de données créé par le bot et sa présence
effective sur Hostinger. Voir [la procédure d’exploitation](../shotgun-events.md).
