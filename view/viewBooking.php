<?php
require_once __DIR__ . '/../model/site.php';
require_once __DIR__ . '/../model/seo.php';
require_once __DIR__ . '/../components/artist-modal.php';

function renderBooking(): string
{
    $artists = require __DIR__ . '/../model/artists.php';
    $site = dfrSite();
    $escape = static fn(string $text): string => htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
    $contact = $site['contact'];
    $labelMail = $contact . '?subject=' . rawurlencode('Booking ou presse — Dao Family Records');
    ob_start();
    ?>
    <main class="mainBooking editorialPage" id="main-content" tabindex="-1">
        <header class="editorialHeader bookingContact">
            <h1 id="booking-title">Booking &amp; presse</h1>
            <a id="booking-contact" class="bookingAction btnPrimary" href="<?= $escape($labelMail) ?>">
                <i class="fas fa-envelope" aria-hidden="true"></i> Contacter le label
            </a>
        </header>

        <div class="bookingNote" id="booking-request">
            <p><strong>Programmation</strong> Indiquez l’artiste, la date, le lieu et la ville.</p>
            <p><strong>Presse</strong> Écrivez au label pour obtenir les photos en haute définition et leurs crédits.</p>
        </div>

        <section aria-labelledby="booking-artists">
            <div class="editorialSectionHeading">
                <h2 id="booking-artists">Contacts par artiste</h2>
            </div>
            <div class="bookingGrid">
                <?php foreach ($artists as $id => $artist): ?>
                    <?php
                    $name = $artist['name'];
                    $artistContact = isset($artist['booking']) ? 'mailto:' . $artist['booking'] : $contact;
                    $bookingMail = $artistContact . '?subject=' . rawurlencode('Booking — ' . $name);
                    $profile = dfrArtistPath($id, $artist);
                    $pressImage = $artist['card_image']['desktop']['src'] ?? null;
                    if ($pressImage === null) {
                        foreach ($artist['gallery'] as $photo) {
                            if (str_starts_with($photo['src'], '/img/')) {
                                $pressImage = $photo['src'];
                                break;
                            }
                        }
                    }
                    ?>
                    <article class="bookingCard" data-artist="<?= $escape($id) ?>" aria-labelledby="booking-<?= $escape($id) ?>">
                        <div class="bookingPortrait">
                            <img src="<?= $escape($artist['image']) ?>" alt="" width="100" height="100" loading="lazy" decoding="async">
                        </div>
                        <div>
                            <h3 id="booking-<?= $escape($id) ?>"><?= $escape($name) ?></h3>
                            <p class="bookingBio"><?= $escape($artist['press_bio']) ?></p>
                        </div>
                        <div class="bookingLinks">
                            <a class="bookingAction" href="<?= $escape($bookingMail) ?>" aria-label="<?= $escape('Booking — ' . $name) ?>">Booking</a>
                            <?php if ($pressImage !== null): ?>
                                <a href="<?= $escape($pressImage) ?>" target="_blank" rel="noopener noreferrer" aria-label="<?= $escape('Photo — ' . $name) ?>">Photo</a>
                            <?php endif; ?>
                            <a href="<?= $escape($profile) ?>" aria-label="<?= $escape('Fiche artiste — ' . $name) ?>"
                                aria-haspopup="dialog" data-artist-modal data-artist="<?= $escape($id) ?>">Fiche artiste</a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>

        <?php renderArtistModal($artists); ?>
    </main>
    <?php
    return ob_get_clean();
}
