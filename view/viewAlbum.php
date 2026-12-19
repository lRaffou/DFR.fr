<?php
require_once __DIR__ . '/../components/releases.php';
require_once __DIR__ . '/../model/catalogue-filters.php';

function renderCataloguePagination(array $pagination, string $location, array $filters): void
{
    if ($pagination['pages'] <= 1) {
        return;
    }
    $pageUrl = static fn(int $page): string => htmlspecialchars('?' . http_build_query($filters + ['page' => $page]) . '#catalog');
    ?>
    <nav class="catalogPagination" aria-label="Pages du catalogue (<?= htmlspecialchars($location) ?>)">
        <?php if ($pagination['page'] > 1): ?>
            <a href="<?= $pageUrl($pagination['page'] - 1) ?>" rel="prev"><i class="fas fa-arrow-left" aria-hidden="true"></i> Précédente</a>
        <?php endif; ?>
        <span aria-current="page">Page <?= $pagination['page'] ?> sur <?= $pagination['pages'] ?></span>
        <?php if ($pagination['page'] < $pagination['pages']): ?>
            <a href="<?= $pageUrl($pagination['page'] + 1) ?>" rel="next">Suivante <i class="fas fa-arrow-right" aria-hidden="true"></i></a>
        <?php endif; ?>
    </nav>
    <?php
}

function renderAlbum(?array $selection = null)
{
    $spotifyMobileCovers = require __DIR__ . '/../model/album-mobile-covers.php';
    $selection ??= dfrCatalogueSelection(
        require __DIR__ . '/../model/releases.php',
        require __DIR__ . '/../model/artists.php',
        $_GET
    );
    $artists = $selection['artists'];
    $artist = $selection['artist'];
    $filters = $selection['filters'];
    $count = $selection['count'];
    $pagination = $selection['pagination'];
    $collaborations = isset($filters['collaborations']);
    $showLatest = $filters === [] && $pagination['page'] === 1;
    $catalogueTitle = $artist !== '' ? $artists[$artist]['name'] : 'Catalogue';
    ob_start();
    ?>
    <main class="mainAlbum editorialPage" id="main-content" tabindex="-1">
        <section class="albumCatalog" id="catalog" aria-labelledby="catalogue-title">
            <header class="editorialHeader">
                <h1 id="catalogue-title">Nos sorties</h1>
                <p>Singles, EP et albums, du plus récent au plus ancien.</p>
            </header>
            <form class="catalogueFilters" method="get" action="/controller/album.php#catalog" aria-label="Filtres du catalogue">
                <label class="catalogueFilterArtist" for="catalogue-artist">
                    <span>Artiste</span>
                    <select id="catalogue-artist" name="artiste">
                        <option value="">Tous les artistes</option>
                        <?php foreach ($artists as $slug => $entry): ?>
                            <option value="<?= htmlspecialchars($slug) ?>"<?= $artist === $slug ? ' selected' : '' ?>><?= htmlspecialchars($entry['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label class="catalogueFilterCollaboration">
                    <input type="checkbox" name="collaborations" value="1"<?= $collaborations ? ' checked' : '' ?>>
                    <span>Collaborations uniquement</span>
                </label>
                <div class="catalogueFilterActions">
                    <button type="submit" class="btnPrimary">Filtrer</button>
                    <?php if ($filters): ?>
                        <a href="/controller/album.php#catalog">Réinitialiser</a>
                    <?php endif; ?>
                </div>
            </form>
            <div class="editorialSectionHeading catalogueToolbar">
                <div class="catalogueTitle">
                    <h2><?= htmlspecialchars($catalogueTitle) ?></h2>
                    <p class="catalogueResults"><?= $count ?> sortie<?= $count > 1 ? 's' : '' ?></p>
                </div>
                <?php renderCataloguePagination($pagination, 'haut', $filters); ?>
            </div>
            <?php if ($count === 0): ?>
                <p class="catalogueEmpty">Aucune sortie ne correspond à cette sélection.</p>
            <?php else: ?>
                <div class="albumGrid">
                    <?php foreach ($pagination['items'] as $index => $release): ?>
                        <?= renderReleaseCard($release, true, $spotifyMobileCovers, lead: $showLatest && $index === 0) ?>
                    <?php endforeach; ?>
                </div>
                <?php renderCataloguePagination($pagination, 'bas', $filters); ?>
            <?php endif; ?>
        </section>
    </main>
    <?php
    return ob_get_clean();
}
