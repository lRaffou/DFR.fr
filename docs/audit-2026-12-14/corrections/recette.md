# Corrections du 14 décembre 2026

Les corrections sont publiées sur daofamilyrecords.fr après la revue Patron-Web v1.3.0. Trois agents ont participé à l’implémentation et aux revues croisées. Le pilote a vérifié les parcours en local et sur le domaine public.

| Lot | Commit |
| --- | --- |
| Clavier, fiches artistes, lecteur vidéo, descriptions et partage | `38acfbf` |
| Informations du site, confidentialité, pied de page et sitemap | `221b302` |
| Domaine canonique et en-têtes HTTP | `d8552eb` |
| Surveillance du site et documentation opérationnelle | `f8957d1` |

Le retour à la version précédente du code est identifiable au commit `3650abe`. Pour annuler un lot, utiliser `git revert` sur son commit et publier le nouveau commit. Le catalogue généré reste hors Git.

Les fiches artistes utilisent un dialogue HTML natif. Le fond est rendu inerte par le navigateur, les liens directs et les cadrages existants sont conservés. Le contact imbriqué se ferme aussi lors d’un retour arrière. Le lien « Aller au contenu » est présent sur les sept pages. Le bouton de retour de la 404 utilise un rouge offrant environ 5,56 de contraste contre le texte blanc. Les mouvements décoratifs tiennent compte de `prefers-reduced-motion`.

La lecture vidéo de la page Vidéos se fait dans un panneau unique de la page, avec le nom du morceau, un bouton « Fermer le lecteur » et un lien YouTube. Un seul iframe existe après activation. Changer de vidéo remplace le lecteur et le fermer retire son iframe, puis rend le focus au déclencheur. La hauteur du lecteur reste au minimum de 200 pixels. Cette disposition tient compte de la gestion des touches par le document YouTube. Les événements clavier de ce document tiers ne sont pas transmis à DFR. La fermeture via les contrôles DFR reste disponible et testée. Les aperçus de l’accueil gardent leur fonctionnement sur place.

Les grandes pages possèdent des descriptions distinctes et un aperçu de partage. L’image par défaut est la photo horizontale de Red Marshal déjà utilisée sur l’accueil. Les fiches artistes gardent leur portrait spécifique. Les URL de pagination existantes sont conservées et disposent d’une canonical propre. Les paramètres inutiles sont retirés de la canonical et les sélections sans résultat reçoivent `noindex, follow`. La sélection affichée et les métadonnées utilisent le même contexte normalisé.

La page Informations et confidentialité indique les faits confirmés sur le label et la gestion du site par Thao. Elle décrit le rôle des services externes et renvoie à leurs politiques officielles. L’identité complète de l’éditeur, le statut juridique de DFR, ses coordonnées réglementaires et l’inventaire réel des traceurs restent à compléter. Cette page ne constitue donc pas une validation complète des mentions légales ou du régime de consentement.

Les deux agendas Shotgun continuent à afficher les publications des organisateurs. Pour importer aussi les dates dans `model/events.php` ou un flux équivalent alimentant les cartes DFR et l’accueil, l’API officielle demande un identifiant organisateur et un jeton Smartboard. Les requêtes serveur publiques testées sont refusées par Shotgun. Le prérequis est consigné au README et aucun import non vérifiable n’a été ajouté. [Accès API Shotgun](https://support-pro.shotgun.live/hc/fr/articles/33561354477970-Trouvez-votre-ID-Organisateur-et-votre-jeton-API).

| Vérification | Résultat et preuve |
| --- | --- |
| Syntaxe finale | 45 fichiers PHP et trois fichiers JavaScript valides. |
| Tests existants | 56 contrôles événements et les 59 tests Spotify réussis. |
| Surveillance | 19 nouveaux contrôles ciblés couvrent dates, retards, fichiers absents ou corrompus et dernier succès d’une autre playlist ou d’une simulation. |
| Fiche depuis Booking et l’accueil | Ouverture sur place, lien direct, fermeture et retour au déclencheur vérifiés. |
| Historique | Précédent ferme la fiche et le contact imbriqué. Suivant rouvre la fiche seule. |
| Vidéo | Lecture réelle, changement de morceau, unicité de l’iframe, arrêt par retrait de l’iframe et retour du focus vérifiés. |
| Petit écran | Les sept pages passent en 390 px en local et production. Fiche artiste et page Informations passent aussi en 320 px. Un débordement du long titre Informations a été corrigé puis recontrôlé. |
| Métadonnées publiques | Neuf URL représentatives en 200, avec huit propriétés Open Graph, canonical cohérente et une cible de contenu. `production-http.json`. |
| Ressources livrées | 15 fichiers CSS et JS versionnés, réellement référencés par les pages, sont identiques aux sources locales après normalisation CRLF/LF. `production-assets.json`. |
| Sitemap | 14 URL répondent en 200. La nouvelle page Informations figure dans le sitemap. |
| Hôte public | `www` redirige en 301 vers le domaine sans `www`, avec chemin et paramètres conservés. |
| Protection HTTP | HSTS limité à 86400 secondes sur HTTPS, `nosniff`, politique de référent, `SAMEORIGIN` et `frame-ancestors 'self'` observés sur Hostinger. Lecteur YouTube réel testé sous ces en-têtes. |
| Routes protégées et 404 | Git, scripts et documents restent en 403. Une route inexistante répond en 404. |

Le workflow de surveillance contrôle les sept pages et la fraîcheur du catalogue toutes les six heures, à la minute 17 UTC. Son premier passage réel sur `f8957d1` a réussi, y compris les tests du script, les réponses HTTP et le contrôle de fraîcheur. [Exécution GitHub Actions](https://github.com/lRaffou/DFR.fr/actions/runs/49263345656).

Ce contrôle externe n’accède pas aux jetons ou au dernier succès privé Spotify. Il indique explicitement `not_checked` pour cette partie. Le script peut contrôler le fichier privé lorsqu’il est lancé sur Hostinger. Les notifications suivent les préférences GitHub du compte. Les délais de planification et la désactivation après 60 jours d’inactivité d’un dépôt public sont documentés au README.

La checklist jointe reprend celle de l’audit et actualise uniquement les contrôles couverts par cette livraison. Les captures et les JSON gardent les preuves. Les contrôles sur appareils physiques, lecteur d’écran, métriques terrain, Search Console, traceurs, sauvegardes et restauration restent à effectuer avec les appareils ou accès adaptés. Les polices locales sont conservées en attendant une mesure permettant de justifier un nouvel export.
