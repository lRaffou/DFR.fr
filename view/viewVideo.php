<?php
require_once __DIR__ . '/../components/media.php';

function renderVideo()
{
    $videos = require __DIR__ . '/../model/videos.php';
    $featured = $videos['recent'][0];
    $escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
    $galleries = [];
    foreach (['recent' => 'Audios officiels', 'collection' => 'Clips et lives'] as $section => $heading) {
        $items = array_filter($videos[$section], static fn(array $video): bool => $video['id'] !== $featured['id']);
        if ($items) {
            $galleries[$section] = ['heading' => $heading, 'items' => $items];
        }
    }
    ob_start();
    ?>
    <main class="mainVideo editorialPage" id="main-content" tabindex="-1">
        <header class="editorialHeader">
            <h1>Vidéos</h1>
            <?php if ($galleries): ?>
                <nav class="videoSectionLinks" aria-label="Sections vidéos">
                    <?php foreach ($galleries as $section => $gallery): ?>
                        <a href="#video-<?= $section ?>"><?= $gallery['heading'] ?></a>
                    <?php endforeach; ?>
                    <a href="<?= $escape($videos['channel']) ?>" target="_blank" rel="noopener noreferrer" aria-label="YouTube de Dao Family Records"><i class="fab fa-youtube" aria-hidden="true"></i> YouTube</a>
                </nav>
            <?php endif; ?>
        </header>

        <section class="videoFeature" aria-labelledby="featured-video-title">
            <article class="videoFeaturePanel">
                <div class="videoFeatureMedia" data-video="<?= $escape($featured['id']) ?>" data-title="<?= $escape($featured['artist'] . ' — ' . $featured['title']) ?>"><?= renderYouTubePreview($featured) ?></div>
                <div class="videoFeatureCopy">
                    <p class="videoFormat">Audio officiel</p>
                    <h2 id="featured-video-title"><?= $escape($featured['title']) ?></h2>
                    <p class="videoCredits"><?= $escape($featured['artist']) ?> · <time datetime="<?= $escape($featured['date']) ?>"><?= (new DateTimeImmutable($featured['date']))->format('d/m/Y') ?></time></p>
                    <a class="videoFeatureLink" href="https://www.youtube.com/watch?v=<?= rawurlencode($featured['id']) ?>" target="_blank" rel="noopener noreferrer"><i class="fab fa-youtube" aria-hidden="true"></i> Écouter sur YouTube</a>
                </div>
            </article>
        </section>

        <section id="videoPlayer" class="videoInlinePlayer" aria-labelledby="video-player-title" hidden>
            <div class="videoInlineHeading">
                <h2 id="video-player-title">Lecteur vidéo</h2>
                <div class="videoInlineActions">
                    <button id="videoPlayerClose" type="button" class="btnSecondary">Fermer le lecteur</button>
                    <a id="videoPlayerYoutube" class="btnSecondary" target="_blank" rel="noopener noreferrer">Ouvrir sur YouTube <i class="fas fa-arrow-up-right-from-square" aria-hidden="true"></i></a>
                </div>
            </div>
            <div id="videoPlayerMedia" class="videoInlineMedia"></div>
        </section>

        <?php foreach ($galleries as $section => $gallery): ?>
            <section class="videoGallery" id="video-<?= $section ?>" aria-labelledby="video-<?= $section ?>-title">
                <div class="editorialSectionHeading">
                    <h2 id="video-<?= $section ?>-title"><?= $gallery['heading'] ?></h2>
                    <?php if ($section === 'collection'): ?>
                        <a href="<?= $escape($videos['playlist']) ?>" target="_blank" rel="noopener noreferrer">Playlist clips et lives <i class="fas fa-arrow-up-right-from-square" aria-hidden="true"></i></a>
                    <?php endif; ?>
                </div>
                <div class="videoGrid">
                    <?php foreach ($gallery['items'] as $video): ?>
                        <?php $label = $video['artist'] . ' — ' . $video['title']; ?>
                        <article class="videoCard" data-video="<?= $escape($video['id']) ?>" data-title="<?= $escape($label) ?>">
                            <div class="videoThumbnail">
                                <img src="https://img.youtube.com/vi/<?= rawurlencode($video['id']) ?>/hqdefault.jpg"
                                    loading="lazy" decoding="async" width="480" height="360" alt="">
                                <button type="button" class="playButton" aria-label="<?= $escape('Lire ' . $label) ?>">
                                    <i class="fas fa-play" aria-hidden="true"></i>
                                </button>
                            </div>
                            <div class="videoDetails">
                                <h3><?= $escape($video['title']) ?></h3>
                                <p><?= $escape($video['artist']) ?>
                                    <?php if (isset($video['date'])): ?>
                                        <time datetime="<?= $escape($video['date']) ?>"><?= (new DateTimeImmutable($video['date']))->format('d/m/Y') ?></time>
                                    <?php elseif (isset($video['format'])): ?>
                                        <span><?= $escape($video['format']) ?></span>
                                    <?php endif; ?>
                                </p>
                                <a class="videoExternalLink" href="https://www.youtube.com/watch?v=<?= rawurlencode($video['id']) ?>"
                                    target="_blank" rel="noopener noreferrer" title="Ouvrir sur YouTube"
                                    aria-label="<?= $escape('Ouvrir sur YouTube — ' . $label) ?>">
                                    <i class="fab fa-youtube" aria-hidden="true"></i>
                                </a>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endforeach; ?>

    </main>
    <?php
    return ob_get_clean();
}
