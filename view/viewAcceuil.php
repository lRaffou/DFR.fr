<?php
require_once __DIR__ . '/../components/artist-modal.php';
require_once __DIR__ . '/../components/media.php';
require_once __DIR__ . '/../components/projects.php';
require_once __DIR__ . '/../components/releases.php';
require_once __DIR__ . '/../model/seo.php';
require_once __DIR__ . '/../model/site.php';
function renderAcceuil(string $nextEvent)
{
    $releases = require __DIR__ . '/../model/releases.php';
    $videos = require __DIR__ . '/../model/videos.php';
    $artists = require __DIR__ . '/../model/artists.php';
    $firstArtist = array_key_first($artists);
    $videoSelection = [$videos['recent'][0]];
    foreach ($videos['collection'] as $video) {
        if (in_array($video['id'], ['AAEuRLXiaZE', 'X3FYFQ_Ywd0'], true)) {
            $videoSelection[] = $video;
        }
    }
    $site = dfrSite();
    $playlistUrl = htmlspecialchars($site['social']['Spotify']['url']);
    $spotifyMobileCovers = require __DIR__ . '/../model/album-mobile-covers.php';
    ob_start();
    ?>
    <main class="mainHome" id="main-content" tabindex="-1">

        <section class="homeHero" aria-labelledby="home-title">
            <div class="homeStage">
                <div class="homeIntro">
                    <h1 id="home-title">Dao Family
                        <span>Records
                            <svg viewBox="0 0 42 24" width="42" height="24" fill="none" stroke="currentColor" stroke-width="2.6" aria-hidden="true">
                                <path d="M2 10v4m5-9v14m5-11v8m5-14v20m5-16v12m5-9v6m5-12v18m5-14v10m4-7v4"/>
                            </svg>
                        </span>
                    </h1>
                    <p class="homeLocation">Label de musique électronique à Toulouse</p>
                    <div class="homeActions">
                        <a href="#playlist-dfr" class="btnPrimary"><i class="fas fa-play" aria-hidden="true"></i> Écouter la playlist</a>
                        <a href="/controller/evenement.php" class="homeAgenda">Agenda <i class="fas fa-arrow-right" aria-hidden="true"></i></a>
                    </div>
                </div>
                <div class="homeShowcase" role="group" aria-label="Les artistes du label">
                    <div aria-live="polite" aria-atomic="true">
                        <?php foreach ($artists as $id => $artist): ?>
                            <?php
                            $first = $id === $firstArtist;
                            $portrait = $artist['card_image']['desktop']['src'] ?? $artist['image'];
                            if ($id === 'dao-brothers') {
                                $portrait = '/img/gallerie/webp/dao-brothers-3.webp';
                            }
                            ?>
                            <a class="homeArtistFeature" href="<?= htmlspecialchars(dfrArtistPath($id, $artist)) ?>"
                                aria-label="<?= htmlspecialchars('Découvrir ' . $artist['name']) ?>" aria-haspopup="dialog"
                                data-artist-modal data-artist="<?= htmlspecialchars($id) ?>"<?= $first ? '' : ' hidden' ?>>
                                <span class="homePortrait">
                                    <img src="<?= htmlspecialchars($portrait) ?>"
                                        alt="" <?= $first ? 'fetchpriority="high"' : 'loading="lazy" decoding="async"' ?>>
                                </span>
                                <span class="homeCaption"><?= htmlspecialchars($artist['name']) ?> <i class="fas fa-chevron-right" aria-hidden="true"></i></span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                    <div class="homeControls" hidden>
                        <?php foreach ([-1 => 'Artiste précédent', 1 => 'Artiste suivant'] as $step => $label): ?>
                            <button type="button" data-step="<?= $step ?>" aria-label="<?= $label ?>">
                                <i class="fas <?= $step < 0 ? 'fa-arrow-left' : 'fa-arrow-right' ?>" aria-hidden="true"></i>
                            </button>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </section>

        <?= $nextEvent ?>

        <section class="homeSection" aria-labelledby="home-releases-title">
            <div class="homeSectionHeading">
                <h2 id="home-releases-title">À la une</h2>
                <a href="/controller/album.php">Toutes les sorties <i class="fas fa-arrow-right" aria-hidden="true"></i></a>
            </div>
            <div class="releasesGrid">
                <?php foreach ($releases['featured'] as $index => $release): ?>
                    <?= renderReleaseCard($release, spotifyMobileCovers: $spotifyMobileCovers, lead: $index === 0) ?>
                <?php endforeach; ?>
            </div>
        </section>

        <?= renderHomeProjects(require __DIR__ . '/../model/projects.php') ?>

        <section class="homeSection homePlaylist" id="playlist-dfr" aria-labelledby="home-playlist-title">
            <div class="homeSectionHeading">
                <h2 id="home-playlist-title">La playlist DFR</h2>
                <a href="<?= $playlistUrl ?>" target="_blank" rel="noopener noreferrer">Ouvrir sur Spotify <i class="fas fa-arrow-up-right-from-square" aria-hidden="true"></i></a>
                <button class="playlistClose" type="button" aria-label="Fermer le lecteur Spotify" title="Fermer le lecteur Spotify" hidden>
                    <i class="fas fa-xmark" aria-hidden="true"></i>
                </button>
            </div>
            <div class="spotifyPlayer">
                <a class="spotifyPreview" href="<?= $playlistUrl ?>"
                    data-player-src="https://open.spotify.com/embed/playlist/<?= DFR_SPOTIFY_PLAYLIST ?>"
                    data-player-title="Playlist Dao Family Records sur Spotify"
                    data-player-allow="autoplay; clipboard-write; encrypted-media; fullscreen; picture-in-picture"
                    target="_blank" rel="noopener noreferrer"><i class="fab fa-spotify" aria-hidden="true"></i> Écouter ici</a>
            </div>
        </section>

        <section class="homeSection" aria-labelledby="home-videos-title">
            <div class="homeSectionHeading">
                <h2 id="home-videos-title">En vidéo</h2>
                <a href="/controller/video.php">Toutes les vidéos <i class="fas fa-arrow-right" aria-hidden="true"></i></a>
            </div>
            <div class="homeVideos">
                <?php foreach ($videoSelection as $video): ?>
                    <article class="homeVideo">
                        <div class="homeVideoPlayer"><?= renderYouTubePreview($video, eager: false) ?></div>
                        <div class="homeVideoInfo">
                            <h3><a href="https://www.youtube.com/watch?v=<?= rawurlencode($video['id']) ?>" target="_blank" rel="noopener noreferrer"><?= htmlspecialchars($video['title']) ?></a></h3>
                            <p><?= htmlspecialchars($video['artist'] . ' · ' . ($video['format'] ?? 'Audio officiel')) ?></p>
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
?>
