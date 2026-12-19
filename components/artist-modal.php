<?php
require_once __DIR__ . '/../model/seo.php';

function renderArtistModal(array $artists): void
{
    $profiles = array_map(static function (array $artist): array {
        unset($artist['slug'], $artist['card_image'], $artist['press_bio']);
        return $artist;
    }, $artists);
    ?>
    <dialog id="artistModal" class="artistModal" aria-labelledby="artist-dialog-name"
        data-artist-share-page="<?= htmlspecialchars(dfrAbsoluteUrl('/controller/artiste.php'), ENT_QUOTES, 'UTF-8') ?>">
        <div class="modalContent">
            <div class="artistModalBar">
                <button type="button" class="closeModal" aria-label="Fermer la fiche artiste" autofocus><i class="fas fa-xmark" aria-hidden="true"></i></button>
            </div>
            <div id="artistDetailsContainer"></div>
        </div>
    </dialog>
    <script type="application/json" id="artistData"><?= json_encode($profiles, JSON_THROW_ON_ERROR | JSON_HEX_TAG | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?></script>
    <?php
}
