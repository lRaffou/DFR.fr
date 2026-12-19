<?php
function renderReleaseCard(array $release, bool $catalogue = false, array $spotifyMobileCovers = [], bool $lead = false): string
{
    $prefix = $catalogue ? 'album' : 'release';
    $latest = $catalogue && $lead;
    $cover = $release['image'];
    $mobileCover = $release['mobile_image'] ?? $spotifyMobileCovers[$cover] ?? null;
    if (str_starts_with($cover, '/img/albums/webp/')) {
        $localThumbnail = '/img/albums/webp/mobile/' . basename($cover);
        if (is_file(__DIR__ . '/..' . $localThumbnail)) {
            $mobileCover = $localThumbnail;
        }
    }
    // Sur l’accueil, la pochette principale occupe toute la largeur du téléphone.
    if ($lead && !$catalogue) {
        $mobileCover = null;
    }
    $remoteThumbnail = $mobileCover !== null && str_starts_with($mobileCover, 'https://');
    $spotify = htmlspecialchars($release['spotify']);
    $title = htmlspecialchars($release['title']);
    $artist = htmlspecialchars($release['artist']);
    $listenLabel = htmlspecialchars($release['link_label']);
    ob_start();
    ?>
    <a class="<?= $prefix ?>Card<?= $latest ? ' albumCard--lead' : '' ?>" href="<?= $spotify ?>" target="_blank" rel="noopener noreferrer"
        aria-label="<?= $title ?> — <?= $artist ?> · <?= $listenLabel ?>">
        <span class="<?= $prefix ?>Image coverLink">
            <?php if ($mobileCover !== null): ?>
                <picture>
                    <source media="(max-width: 540px)" srcset="<?= htmlspecialchars($mobileCover) ?>"<?= $remoteThumbnail ? ' data-album-thumbnail' : '' ?>>
            <?php endif; ?>
            <img src="<?= htmlspecialchars($cover) ?>" alt="" <?= $latest ? 'fetchpriority="high"' : 'loading="lazy" decoding="async"' ?>>
            <?php if ($mobileCover !== null): ?>
                </picture>
            <?php endif; ?>
        </span>
        <div class="<?= $prefix ?>Info">
            <?php if ($latest): ?><p class="albumLeadLabel">Dernière sortie</p><?php endif; ?>
            <?php if ($catalogue): ?>
                <h2><?= $title ?></h2>
            <?php else: ?>
                <h3><?= $title ?></h3>
            <?php endif; ?>
            <p<?= $catalogue ? ' class="artistName"' : '' ?>><?= $artist ?></p>
            <?php if ($catalogue): ?>
                <p class="releaseDate">
                    <time datetime="<?= htmlspecialchars($release['date']) ?>"><?= dfrReleaseDateLabel($release['date']) ?></time>
                </p>
            <?php endif; ?>
            <span class="btnListen">
                <i class="fab fa-spotify" aria-hidden="true"></i>
                <?php if (!$catalogue || $latest): ?><?= $listenLabel ?><?php endif; ?>
            </span>
        </div>
    </a>
    <?php
    return ob_get_clean();
}
