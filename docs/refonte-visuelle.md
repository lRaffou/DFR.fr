# Refonte visuelle DFR · 19 décembre 2026

## Brief et critères de publication

La priorité pour le public du label toulousain est de découvrir les artistes, écouter leurs titres et retrouver les soirées. Les programmateurs doivent accéder à la fiche et au contact d’un artiste sans perdre leur page. La demande porte sur l’identité visuelle de toute la vitrine, en français, sur écran étroit et sur ordinateur.

Le [point de retour d2ebe84](https://github.com/lRaffou/DFR.fr/commit/d2ebe84) précède les changements. Conserver le logo du label, les photos et leurs fonds, les couleurs des pochettes, les liens publics et les données de production. Aucun service supplémentaire. Le prototype de revue est le rendu PHP local, avec les mêmes contenus que la version précédente. Référence de travail Patron-Web 1.4.0.

- Depuis l’accueil, changer de portrait, ouvrir une fiche puis revenir au portrait choisi. Sans JavaScript, conserver un lien direct vers le profil.
- Consulter les sorties, appliquer les filtres et accéder à Spotify. Garder les pochettes entières.
- Sur la page Vidéos, ouvrir un lecteur et revenir au déclencheur. Préserver les liens directs et le chargement à la demande.
- Consulter les deux agendas Shotgun puis une édition archivée. Le calendrier reste la source de vérité.
- Depuis Booking, ouvrir une fiche ou préparer un e-mail. Garder les solutions de copie et de webmail.

Refuser la publication en cas de perte de contenu, d’action bloquée ou de navigation coupée. Le dépôt GitHub pilote le déploiement Hostinger. Pour revenir en arrière, annuler le commit de refonte avec `git revert`, vérifier les parcours puis pousser le commit d’annulation. Préserver les données de synchronisation.

## Direction graphique et composants

Le portrait et le nom du label partagent le premier écran. Le format horizontal réserve la partie gauche au texte. En format étroit les commandes passent sous les visages. Le bouton de lecture et les accents rouges guident vers la musique. Le motif de sillons revient dans les en-têtes et le disque de la playlist.

- La grille de `css/style.css` utilise 90 % de la fenêtre dans la limite de 1 320 px. L’écart entre éléments varie de 16 à 28 px et celui des sections de 48 à 88 px. Les titres de section reprennent les deux obliques rouges. Les genres de chaque artiste restent distincts.
- Les portraits proviennent des photos DFR déjà présentes. Pour Dao Brothers, la photo de groupe de la galerie garde les deux visages à distance du titre. Le premier portrait est prioritaire. Les suivants sont chargés à la demande. Les commandes changent le portrait sans minuteur. La fiche réutilise le dialogue et les URL partageables du site.
- [Anton](https://fonts.google.com/specimen/Anton) sert aux titres d’affiche. Le fichier latin WOFF2 de 18 612 octets est livré localement avec [sa licence](../fonts/Anton/OFL.txt). Les textes et les commandes conservent Montserrat. Aucune police distante à l’ouverture du site.
- Les boutons d’écoute restent visibles sans survol. Le triangle de lecture se décale légèrement à droite pour équilibrer son poids visuel. Le lecteur YouTube utilise une largeur explicite pour rester dans l’écran malgré sa hauteur minimale de 200 px.

## Vérification locale

[Grille des contrôles retenus](audit-2026-12-19/visuel/checklist.csv). Revue du rendu PHP et essais Playwright sous Windows le 19 décembre 2026. Deux agents ont travaillé sur les événements et les artistes. Un troisième a comparé les parcours avant et après indépendamment des modifications.

| Format | Version de départ | Refonte |
| --- | --- | --- |
| Ordinateur 1 440 × 900 | [Avant](audit-2026-12-19/visuel/avant-1440.jpg) | [Après](audit-2026-12-19/visuel/apres-1440.jpg) |
| Mobile 390 × 844 | [Avant](audit-2026-12-19/visuel/avant-390.jpg) | [Après](audit-2026-12-19/visuel/apres-390.jpg) |

En grand écran, le départ des titres, des boutons et des pochettes suit le même axe. Sur mobile, le nom reste cliquable à droite des flèches. La comparaison utilise le même catalogue local, la même largeur et les polices chargées pour chaque version.

- [Chrome 159](audit-2026-12-19/visuel/local-chromium.json) et [WebKit 26.5](audit-2026-12-19/visuel/local-webkit.json) ont affiché les sept pages et la 404 aux largeurs 320, 390, 768, 1 024 et 1 440 px. Chaque ligne de mesure indique largeur de fenêtre, largeur du document, bord inférieur du menu et nombre de titres h1.
- Les [parcours](audit-2026-12-19/visuel/parcours.json) et leur [variante avec mouvement réduit](audit-2026-12-19/visuel/mouvement-reduit.json) utilisent des réponses simulées pour les services tiers. Ils couvrent les sept portraits, l’historique, le partage, les contacts, les filtres, les lecteurs et les archives. Le test porte sur les commandes et les liens. Il ne valide ni la diffusion de contenus sur un compte tiers ni la réception d’un e-mail.
- Avec le texte à 200 %, le sélecteur d’artiste dépassait sur WebKit à 320, 375 et 390 px. Le passage du libellé au-dessus du champ ramène la largeur du document à celle de la fenêtre sur ces trois formats. Le lecteur ouvert a été retesté de 320 à 768 px. Les agendas Shotgun réels ont aussi répondu 200. Une date future a été simulée uniquement dans le navigateur.
- Les mesures du libellé The Red Night sur le fond photographique ont conduit à éclaircir sa couleur en #ffc1c4. La revue a mesuré un minimum de 5,20 pour 1 sur 22 largeurs d’accueil. Cela couvre ce libellé uniquement. Essais mobiles en fenêtres redimensionnées ou émulées. Aucun contrôle sur téléphone physique ni avec lecteur d’écran.
- Les contrôles PHP des événements, du producteur Shotgun, de la surveillance et de Spotify sont passés, ainsi que la vérification de syntaxe du JavaScript et les 32 scénarios de relance. Les workflows, les données et le code des synchronisations restent inchangés.

## Références de compatibilité

Pages MDN consultées le 19 décembre 2026. Les [requêtes de conteneur](https://developer.mozilla.org/fr/docs/Web/CSS/Reference/At-rules/@container) adaptent les composants selon la place disponible. Le cadrage utilise [object-position](https://developer.mozilla.org/fr/docs/Web/CSS/object-position). Le texte utilise [font-display](https://developer.mozilla.org/fr/docs/Web/CSS/@font-face/font-display) avec la valeur swap et des polices de repli. La transition du portrait est réservée aux navigateurs qui signalent une [préférence de mouvement](https://developer.mozilla.org/fr/docs/Web/CSS/@media/prefers-reduced-motion) sans réduction.

## Livraison et reprise

Le [commit de refonte 5f35402](https://github.com/lRaffou/DFR.fr/commit/5f35402) suit directement le point de retour. Pour retirer uniquement ce changement, exécuter `git revert 5f35402` depuis une copie propre et à jour, vérifier le résultat localement puis pousser le commit d’annulation. Le commit de documentation peut rester en place.

Le 19 décembre 2026, après déploiement sur [daofamilyrecords.fr](https://daofamilyrecords.fr/), les [contrôles publics](audit-2026-12-19/visuel/prod.json) confirment les sept réponses 200, la réponse 404 attendue et les 16 ressources CSS, JavaScript et WOFF2 examinées. Comparaison exacte des fichiers servis et locaux après normalisation des fins de ligne pour le texte. Les ressources conditionnelles non utilisées, comme le style de la prochaine date, ne figurent pas dans cette comparaison. La vérification ne permet pas de lire le code PHP du serveur.

Le [test Chrome en production](audit-2026-12-19/visuel/live-chromium.json) a contrôlé la mise en page, les polices et la navigation entre portraits avec ouverture et fermeture de la fiche de Red Marshal aux cinq largeurs. Les deux flux publics sont restés accessibles. Aucun programme de synchronisation modifié.

## Iconographie et identité du label · 19 décembre 2026

Les commandes utilisent les SVG de [Font Awesome Free 6.5.2](https://github.com/FortAwesome/Font-Awesome/tree/6.5.2/svgs) intégrés à `css/icons.css` sous [licence CC BY 4.0](https://fontawesome.com/license/free). Pour ajouter un pictogramme, conserver son tracé et sa boîte de dessin, puis déclarer le masque dans cette feuille. Le libellé visible ou le nom accessible du bouton porte le sens de l’action. Masquer le pictogramme décoratif aux lecteurs d’écran avec `aria-hidden="true"`.

Les flèches servent à parcourir les portraits et les pages. Le chevron ouvre une fiche. La flèche qui sort du carré reste réservée aux destinations externes. Le logo, l’onde sonore rouge et les sillons du disque gardent leur dessin propre à DFR.

Les [retours de webdesigners](https://www.reddit.com/r/web_design/comments/1yavvmf/questions_on_seemingly_aigenerated_websites/) et les [critiques d’interfaces](https://www.reddit.com/r/UI_Design/comments/1xifkp9/what_is_it_about_aidesigned_interfaces_that_makes/) citent les pictogrammes systématiques, les textes répétitifs et les cartes toutes identiques. Ce sont des perceptions. [Nielsen Norman Group](https://www.nngroup.com/articles/ai-prototyping/) décrit aussi la tendance des outils de prototypage à répéter des modèles familiers. Pour DFR, privilégier les portraits, les pochettes, les lieux et les affiches du label. Avant d’ajouter une icône, vérifier quelle action elle permet de distinguer.

Contrôles locaux sur Chrome 159 et WebKit 26.5, aux largeurs 320, 390, 768, 1 024 et 1 440 px. Vérification des masques, des commandes du portrait, des deux boutons de fermeture et des indicateurs de programme ouvert ou fermé. Les contrôles PHP des événements et du producteur Shotgun passent également.

## Direction éditoriale du label · 19 décembre 2026

La [passe éditoriale 8c879b9](https://github.com/lRaffou/DFR.fr/commit/8c879b9) conserve le rouge, le logo, les caractères Anton et Montserrat et l’onde de DFR. Le [point de retour 4153ecd](https://github.com/lRaffou/DFR.fr/commit/4153ecd) a été créé avant la première modification. Les choix ci-dessous actualisent la direction graphique précédente. Le référentiel reste Patron-Web 1.4.0.

Le public doit pouvoir reconnaître les artistes, écouter un titre et retrouver une soirée depuis son téléphone. Les programmateurs doivent pouvoir contacter le label ou ouvrir la fiche d’un artiste sans quitter Booking. Le prototype PHP utilise les mêmes données locales des deux côtés de la comparaison. Les [archives du label](../model/events.php) fournissent les lieux, les dates et les noms cités. Les photographies viennent des galeries DFR existantes.

| Écran | Avant | Après |
| --- | --- | --- |
| 390 × 844 | [Accueil](audit-2026-12-19/edition/avant-390.jpg) | [Accueil](audit-2026-12-19/edition/apres-390.jpg) |
| 1 440 × 900 | [Accueil](audit-2026-12-19/edition/avant-1440.jpg) | [Accueil](audit-2026-12-19/edition/apres-1440.jpg) |

Sur [l’accueil entier](audit-2026-12-19/edition/accueil-entier.jpg), une pochette ouvre la sélection, deux autres l’accompagnent. Les liens vers les soirées associent une photo de scène à un texte court. Les visiteurs peuvent ouvrir le lecteur dans la page ou rejoindre Spotify. Sur un téléphone, la première pochette utilise sa source de 640 px. Pour Red Destruction, elle pèse 56 660 octets contre 8 736 pour la miniature de 256 px. Les deux autres conservent leurs miniatures. Toutes restent en chargement différé.

Les titres seuls remplacent les phrases qui répétaient le nom des rubriques. Sur grand écran, la page Artistes montre trois portraits puis quatre. Les agendas et les archives sont séparés. Les dates, crédits, filtres, fiches, programmes et accès directs restent disponibles. Les synchronisations et leurs données ne changent pas.

### Contrôles de la version 8c879b9

Deux agents ont travaillé sur les portraits et les événements. Un troisième a testé le rendu indépendamment. Il a relevé deux défauts corrigés avant publication. Sur [tablette](audit-2026-12-19/edition/dao-brothers-tablette.jpg), le titre plus étroit laisse les visages de Dao Brothers dégagés. À [200 %](audit-2026-12-19/edition/playlist-zoom.jpg), le disque s’efface si la largeur disponible ne permet plus de lire le lien. Les vérifications de position du lien et du disque couvrent 24 largeurs entre 320 et 1 920 px à 100, 150 et 200 % dans chaque moteur.

Les pages MDN consultées le 19 décembre 2026 documentent les [colonnes de grille](https://developer.mozilla.org/fr/docs/Web/CSS/Reference/Properties/grid-template-columns), le [cadrage](https://developer.mozilla.org/fr/docs/Web/CSS/Reference/Properties/object-position) et les [proportions des images](https://developer.mozilla.org/fr/docs/Web/CSS/Reference/Properties/aspect-ratio). La disposition de base garde les portraits en une colonne et le texte du disque sur fond clair. Les requêtes de conteneur adaptent la disposition quand il reste assez de place.

- [Grille de contrôle](audit-2026-12-19/edition/checklist.csv) et mesures locales avec PHP 8.4.5, Node 20.19.2, [Chrome 159](audit-2026-12-19/edition/local-chromium.json) et [WebKit 26.5](audit-2026-12-19/edition/local-webkit.json). Sept pages et l’erreur 404 sur cinq largeurs. Aucun débordement horizontal constaté.
- [Parcours](audit-2026-12-19/edition/parcours.json) et [mouvement réduit](audit-2026-12-19/edition/parcours-reduits.json). Les deux exécutions finales ont validé 76 scénarios chacune et 63 destinations internes. Un clic automatisé immédiat sur YouTube après l’ouverture de Spotify a dépassé le délai lors d’un premier essai Chrome à 390 px. Le changement de lecteur a ensuite réussi 18 fois par moteur après stabilisation du défilement, au clic et au toucher simulé.
- Les tests des lecteurs simulent les services tiers. Ils vérifient les commandes, les URL et le chargement à la demande. Les deux agendas réels ont aussi répondu en HTTP 200. Aucun envoi de mail, essai sur téléphone physique, contrôle au lecteur d’écran ni validation de diffusion audio ou vidéo sur un compte tiers.
- Les contrôles PHP passent pour les vues, le catalogue Spotify, les événements, Shotgun et la surveillance. Pour revenir à la version précédente, exécuter `git revert 8c879b9` sur une copie propre et à jour, vérifier le rendu puis pousser l’annulation sur `main`. L’application inverse des changements a été vérifiée à blanc avec `git apply --check --reverse`. Aucune restauration des flux n’est nécessaire.

### Vérification publique

Le 19 décembre 2026, [le contrôle sur le domaine du label](audit-2026-12-19/edition/prod.json) a retrouvé les sept pages publiques, la réponse 404 attendue et les 16 fichiers CSS, JavaScript et WOFF2 attendus pour la version 8c879b9, après normalisation des fins de ligne des fichiers texte. Les deux flux publics ont répondu. Le contrôle porte sur les ressources exposées, sans accès au PHP du serveur.

[Chrome sur le site en ligne](audit-2026-12-19/edition/live-chromium.json) a vérifié la largeur, le menu et l’ouverture de la fiche depuis le portrait à cinq largeurs. À 390 et 1 440 px, les trois pochettes, les deux photos des soirées et les trois vignettes vidéo ont été décodées. Les liens depuis l’accueil ont atteint le bon agenda sous le menu, et les dialogues de fiche et de contact se sont ouverts dans Booking.

## Lisibilité des actions · 19 décembre 2026

Pour cette seconde passe, les sept captures fournies ont servi de référence. Deux agents ont travaillé sur les fiches et les liens de Booking et des vidéos. Un troisième a contrôlé les parcours indépendamment. Le site conserve les photos, les polices et les couleurs du label. Les actions directement liées à un nom, une photo ou un titre occupent moins de place. Les liens dans les paragraphes conservent leur soulignement.

| Zone | Avant | Après | Choix |
| --- | --- | --- | --- |
| Booking | [1440 px](audit-2026-12-19/finition/avant-booking-1440.jpg) | [1440 px](audit-2026-12-19/finition/apres-booking-1440.jpg) | Nom vers la fiche, portrait vers la photo de presse et enveloppe pour le contact. Le lien photo de Dao Brothers montre le duo. |
| Vidéos | [1440 px](audit-2026-12-19/finition/avant-video-1440.jpg) | [1440 px](audit-2026-12-19/finition/apres-video-1440.jpg) | La vignette ouvre le lecteur et le logo ouvre YouTube. |
| Fiche artiste | [390 px](audit-2026-12-19/finition/avant-fiche-390.jpg) | [390 px](audit-2026-12-19/finition/apres-fiche-390.jpg) | Le lecteur remplace la pochette à la demande. Les liens directs restent disponibles. La fermeture laisse la biographie lisible. |
| Événements | [1440 px](audit-2026-12-19/finition/avant-events-1440.jpg) | [1440 px](audit-2026-12-19/finition/apres-events-1440.jpg) | Les ancres des soirées et des archives sont regroupées et espacées. |
| Cœur Meurtri | [390 px](audit-2026-12-19/finition/avant-coeur-390.jpg) | [390 px](audit-2026-12-19/finition/apres-coeur-390.jpg) | Shotgun garde un libellé. Les logos identifient les réseaux. |
| Accueil | [390 px](audit-2026-12-19/finition/avant-intro-390.jpg) | [390 px](audit-2026-12-19/finition/apres-intro-390.jpg) | La flèche accompagne le lien vers l’agenda. |
| Playlist | [390 px](audit-2026-12-19/finition/avant-open-390.jpg) | [390 px](audit-2026-12-19/finition/apres-open-390.jpg) | Le vinyle disparaît à l’ouverture. Fermer le lecteur restaure la commande et son focus. |
| Sorties | [390 px](audit-2026-12-19/finition/avant-album-390.jpg) | [390 px](audit-2026-12-19/finition/apres-album-390.jpg) | Un seul arrêt au clavier par disque. |

La [grille Patron-Web 1.4.0](audit-2026-12-19/finition/checklist.csv) concerne les composants modifiés. Le vinyle utilise [le sélecteur CSS :has()](https://developer.mozilla.org/fr/docs/Web/CSS/Reference/Selectors/:has) pour détecter l’aperçu. Sans prise en charge, le lecteur garde un fond clair sans disque. Les pictogrammes [Font Awesome Free](https://fontawesome.com/license/free) sont servis localement. Les synchronisations, les données et le compte Spotify restent inchangés.

### Vérifications de la version 6efcfe4

- [Chrome](audit-2026-12-19/finition/local-chromium.json) et [WebKit](audit-2026-12-19/finition/local-webkit.json) ont affiché sept pages et la 404 aux largeurs 320, 390, 768, 1 024 et 1 440 px. La recherche de débordements a aussi porté sur 13 largeurs de 320 à 1 920 px avec du texte à 100 et 200 %. Un premier test à 390 px a fait ressortir une croix de playlist mal alignée. La version publiée la maintient à droite du titre.
- Les [parcours habituels](audit-2026-12-19/finition/parcours.json) et [à mouvement réduit](audit-2026-12-19/finition/parcours-reduits.json) ont couvert 76 scénarios chacun et 63 destinations internes. Les services tiers étaient simulés. Les contrôles PHP des événements, de Shotgun, de Spotify et de la surveillance ont réussi.
- Sur [le domaine DFR](audit-2026-12-19/finition/fin-prod.json), les 16 fichiers CSS, JavaScript et WOFF2 correspondent à la copie Git, après normalisation des fins de ligne pour le texte. Les [tests du lecteur](audit-2026-12-19/finition/live-cycles.json) vérifient deux ouvertures et fermetures successives de la playlist et le remplacement de la pochette dans la fiche avec une réponse Spotify simulée. Les captures montrent aussi le vrai lecteur Spotify.
- Le lecteur peut tronquer le nom de la playlist sur téléphone et rogner le texte de la pochette. Dans WebKit sous Windows, utiliser Tab pour sortir du lecteur avant Échap, ou la commande visible pour fermer la fiche. Aucun essai sur téléphone physique ni lecture audio. Aucun message envoyé.
- Pour rétablir la présentation de `933f497`, exécuter `git revert 6efcfe4` sur une copie propre à jour, tester et pousser sur `main`. Le correctif inverse a été vérifié avec `git apply --check --reverse` sans modifier le site.

## Favicon du 19 décembre 2026

Le contrôle indépendant a retrouvé le logo de navigation blanc et transparent (193 × 327 px) dans le favicon de toutes les pages. Le fichier de secours à la racine répondait en 404. La version `af904d5` garde ce logo dans la navigation et reprend le monogramme blanc sur fond noir pour les onglets et la recherche.

[Comparaison simulée sur fond clair et dans une pastille ronde](audit-2026-12-19/favicon.png) · [Contrôles en production](audit-2026-12-19/favicon.json)

- **WEB-140 et WEB-170** · Les 14 URL du sitemap, `/index.php` et la page 404 déclarent les mêmes icônes. Les trois fichiers répondent en HTTP 200. Le PNG 96 px et l’icône tactile 180 px sont opaques et identiques pixel par pixel aux originaux. Les trois tailles du fichier ICO (16, 32 et 48 px) ont été décodées sous Windows.
- **WEB-146** · La propriété Search Console confirme que l’accueil est indexé. La demande du 19 décembre a rejoint la file d’exploration prioritaire. L’icône publique dans les résultats reste à vérifier après traitement par Google. [Consignes de Google Search Central sur les favicons](https://developers.google.com/search/docs/appearance/favicon-in-search?hl=fr).
