# Recette des relances automatiques — 19 décembre 2026

## Version et périmètre

Le commit `2d0f078` ajoute une relance des jobs échoués pour Shotgun et la
surveillance du site. Le contrôleur attend deux minutes, relit le résultat et
demande au maximum une relance automatique de la première tentative. Les
annulations, les autres branches, les autres dépôts et les pull requests sont
exclus. Une relance manuelle déjà commencée bloque la demande automatique.

Le runner standard est réservé au dépôt public. Le contrôleur n’utilise aucun
checkout, cache, artefact ou jeton personnel ; seul le jeton temporaire GitHub
reçoit `actions: write` pour ce job. Le site et les données de production ne
sont pas modifiés par le test de relance. Référence de recette : Patron-Web 1.4.0.

## Contrôles locaux et revue

Les 32 scénarios du contrôleur passent. Ils exécutent son code réel avec une
API simulée et vérifient les deux chemins de workflow, les échecs et dépassements
de durée, l’arrêt après la tentative 2, les changements pendant l’attente, les
origines non autorisées et les refus d’API. Un POST différent de HTTP 201 ne
produit aucune fausse confirmation. Le jeton reste absent des journaux.

Les 19 contrôles de surveillance, 64 contrôles du collecteur Shotgun et 96
contrôles événements passent. Deux revues indépendantes n’ont relevé aucun
P1/P2. Le test manuel d’échec reste désactivé par défaut et ne s’applique
qu’à la première tentative d’une exécution explicitement choisie.

## Preuve GitHub

Le [contrôle normal](https://github.com/lRaffou/DFR.fr/actions/runs/50498428941)
réussit. Le contrôleur associé
[50498462279](https://github.com/lRaffou/DFR.fr/actions/runs/50498462279) ignore
correctement ce succès sans allouer de runner.

Le [test contrôlé](https://github.com/lRaffou/DFR.fr/actions/runs/50498427950)
est lancé avec `test_retry=true`. Sa première tentative échoue volontairement
le 19 décembre à `14:23:01Z`, avant checkout et avant toute requête vers le site.
Le contrôleur
[50498449096](https://github.com/lRaffou/DFR.fr/actions/runs/50498449096) est
déclenché par `workflow_run` et commence son attente à `14:23:11Z`.

Le journal du contrôleur confirme la permission `Actions: write` et le début
de l’attente à `14:23:12.425Z`. À `14:25:12.944Z`, il confirme l’acceptation de
la demande de relance. Aucun PAT et aucune relance manuelle ne sont intervenus.

Le même run `50498427950` passe ensuite à la tentative 2, démarrée à `14:25:21Z`
et terminée avec succès à `14:25:27Z`. L’étape de simulation est ignorée ; les
tests, les sept pages publiques et la fraîcheur du catalogue sont réellement
contrôlés avec succès. Les paramètres du lancement initial sont donc conservés
sans répéter l’échec simulé.

Le contrôleur de complétion de cette seconde tentative,
[50498687684](https://github.com/lRaffou/DFR.fr/actions/runs/50498687684), est
ignoré et ne demande aucune tentative 3. Le cas d’une tentative 2 elle-même en
échec est couvert par les scénarios locaux ; il n’a pas été provoqué en
production. La même logique de contrôleur couvre les deux chemins de workflow.

La chaîne échec initial → `workflow_run` → attente → API avec `GITHUB_TOKEN` →
tentative 2 → arrêt est ainsi validée sur GitHub. Les horaires ci-dessus sont
en UTC, soit 15 h 23 à 15 h 25 à Paris le 19 décembre.

La procédure d’exploitation se trouve dans [actions-retry.md](../actions-retry.md).
