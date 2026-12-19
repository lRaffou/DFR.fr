<?php
require_once __DIR__ . '/../model/site.php';

function renderInformation(): string
{
    $contact = dfrSite()['contact'];
    $escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
    ob_start();
    ?>
    <main class="editorialPage mainInformation" id="main-content" tabindex="-1">
        <header class="editorialHeader">
            <h1>Informations et confidentialité</h1>
            <p>Les coordonnées du label et les services utilisés sur ce site.</p>
        </header>
        <div class="informationSections">
            <section aria-labelledby="information-contact">
                <h2 id="information-contact">Le label et le contact</h2>
                <p>Dao Family Records est un label de musique électronique basé à Toulouse. La gestion du site est assurée par Thao.</p>
                <p>Pour une demande de programmation, de presse ou une question sur le site, écrivez au label.</p>
                <p><a href="<?= $escape($contact) ?>">Daofamilyrecords@gmail.com</a></p>
            </section>
            <section aria-labelledby="information-hosting">
                <h2 id="information-hosting">Hébergement</h2>
                <p>Le site est hébergé par Hostinger. Ses coordonnées et ses informations de confidentialité sont disponibles sur ses pages officielles.</p>
                <p><a href="https://www.hostinger.com/legal/universal-terms-of-service-agreement" target="_blank" rel="noopener noreferrer">Informations de l’hébergeur&nbsp;<i class="fas fa-arrow-up-right-from-square" aria-hidden="true"></i></a></p>
                <p><a href="https://www.hostinger.com/legal/privacy-policy" target="_blank" rel="noopener noreferrer">Confidentialité chez Hostinger&nbsp;<i class="fas fa-arrow-up-right-from-square" aria-hidden="true"></i></a></p>
            </section>
            <section aria-labelledby="information-email">
                <h2 id="information-email">Vos demandes par e-mail</h2>
                <p>Les informations que vous transmettez par e-mail servent à traiter votre demande et à vous répondre. Vous pouvez contacter le label à la même adresse pour toute question concernant les données que vous lui avez communiquées.</p>
                <p>Les boutons de contact proposent votre application de messagerie, Gmail ou Outlook.com, ainsi que la copie de l’adresse. Le message est envoyé depuis la messagerie que vous choisissez.</p>
            </section>
            <section aria-labelledby="information-media">
                <h2 id="information-media">Musique, vidéos et billetterie</h2>
                <p>Spotify fournit les écoutes et certaines pochettes, YouTube les vidéos et leurs miniatures, et Shotgun les agendas et les liens de billetterie.</p>
                <p>L’affichage de ces contenus établit une connexion avec ces fournisseurs. Ils peuvent recevoir des informations techniques de connexion et utiliser des cookies selon leurs propres règles et les réglages de votre navigateur.</p>
                <ul>
                    <li><a href="https://www.spotify.com/fr/legal/privacy-policy/" target="_blank" rel="noopener noreferrer">Confidentialité Spotify&nbsp;<i class="fas fa-arrow-up-right-from-square" aria-hidden="true"></i></a></li>
                    <li><a href="https://policies.google.com/privacy?hl=fr" target="_blank" rel="noopener noreferrer">Confidentialité Google et YouTube&nbsp;<i class="fas fa-arrow-up-right-from-square" aria-hidden="true"></i></a></li>
                    <li><a href="https://support.shotgun.live/hc/fr/articles/14330537455762" target="_blank" rel="noopener noreferrer">Confidentialité Shotgun&nbsp;<i class="fas fa-arrow-up-right-from-square" aria-hidden="true"></i></a></li>
                </ul>
            </section>
        </div>
    </main>
    <?php
    return ob_get_clean();
}
