# Relance automatique des tâches DFR

La relance est active. Un [test réel sur GitHub](https://github.com/lRaffou/DFR.fr/actions/runs/50498427950)
a confirmé la reprise automatique et le succès de la seconde tentative.
La [recette du 19 décembre 2026](audit-2026-12-19/actions-retry.md) conserve les
preuves et les limites vérifiées.

## Fonctionnement

Le workflow `.github/workflows/auto-retry.yml` observe la fin des deux tâches
« Synchronisation des événements Shotgun » et « Surveillance du site DFR ».
Un échec ou un dépassement de durée à la première tentative déclenche une
attente de deux minutes, puis une seule demande de relance des jobs échoués.
Le même identifiant d’exécution passe à la tentative 2.

Le résultat est relu dans l’API avant et après l’attente. Une relance manuelle
déjà commencée, un succès, une annulation ou un résultat devenu inéligible
annulent la demande automatique. Les tâches ignorées et les demandes de
validation humaine ne sont pas relancées. La concurrence par identifiant de
run et le contrôle de tentative empêchent les demandes automatiques répétées.

La seconde tentative exécute les contrôles habituels. Si elle échoue, l’échec
reste visible ; il n’y a pas de tentative automatique 3. La prochaine exécution
planifiée garde son propre cycle normal. Les données Shotgun restent protégées
par la validation et la publication atomique du collecteur existant.

## Périmètre et coût

La relance exige un dépôt public, sa branche par défaut, un événement source
`schedule`, `push` ou `workflow_dispatch`, et l’un des deux fichiers autorisés.
Les exécutions provenant d’un autre dépôt, d’une autre branche ou d’une pull
request sont exclues. Si les noms ou chemins des tâches changent, mettre à jour
la liste du contrôleur et ses tests.

Le contrôleur utilise uniquement un runner standard `ubuntu-latest` du dépôt
public, sans cache ni artefact. Aucun compte ou abonnement supplémentaire n’est
créé. GitHub annonce la gratuité de ces runners dans les dépôts publics.
[Facturation GitHub Actions](https://docs.github.com/en/actions/concepts/billing-and-usage).

La permission `actions: write` est accordée seulement au job de relance, via le
jeton temporaire `GITHUB_TOKEN`. Aucun PAT, secret Jina, checkout de code ni
artefact du workflow précédent n’est utilisé. Les appels se limitent à la lecture
du run et à la demande `rerun-failed-jobs` du même dépôt. Les redirections HTTP
sont refusées et le jeton n’est jamais journalisé.
[API de relance](https://docs.github.com/en/rest/actions/workflow-runs#re-run-failed-jobs-from-a-workflow-run),
[événement workflow_run](https://docs.github.com/en/actions/reference/workflows-and-actions/events-that-trigger-workflows#workflow_run).

## Vérification

Les scénarios de décision sont testés sans réseau ni jeton réel.

```bash
node scripts/tests-workflow-retry.mjs
```

Pour vérifier toute la chaîne depuis GitHub, lancer manuellement « Surveillance
du site DFR » avec l’option `test_retry` activée. Elle est désactivée par défaut.
Le run porte le nom « Test de relance — surveillance DFR ». Un échec est simulé
avant checkout uniquement à la tentative 1. La tentative 2 passe cette simulation
et vérifie réellement les pages et le catalogue, sans modifier le site.

```bash
gh workflow run site-health.yml --repo lRaffou/DFR.fr --ref main -f test_retry=true
```

Vérifier la première tentative en échec, le déclenchement du contrôleur, son
attente, puis la tentative 2 du même run. Une réponse API 201 prouve uniquement
que la demande est acceptée ; le résultat de la seconde tentative doit être
contrôlé séparément. La limite après un second échec, les courses avec une
relance manuelle et les refus d’API sont couverts par les tests locaux.

Pour arrêter les relances, désactiver uniquement « Relance automatique des tâches
DFR » dans Actions. Les deux tâches d’origine continuent alors leur planification.
