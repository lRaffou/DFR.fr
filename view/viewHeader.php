<?php
require_once __DIR__ . '/../model/site.php';
require_once __DIR__ . '/../model/seo.php';

function renderHeader(
    string $title = 'Dao Family Records',
    bool $includeArtistScript = false,
    array $metadata = [],
    array $stylesheets = []
): string
{
    $site = dfrSite();
    $navigation = $site['navigation'];
    $booking = $site['booking'];
    $allNavigation = [...$navigation, $booking];
    $currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '/index.php', PHP_URL_PATH);
    if ($currentPath === '/') { $currentPath = '/index.php'; }
    $description = $metadata['description'] ?? 'Dao Family Records, label de musique électronique à Toulouse. Découvrez nos artistes, sorties, clips et événements.';
    $canonical = $metadata['canonical'] ?? null;
    if ($canonical === null && in_array($currentPath, array_column($allNavigation, 0), true)) {
        $canonical = dfrAbsoluteUrl($currentPath === '/index.php' ? '/' : $currentPath);
    }
    $shareImage = $metadata['image'] ?? dfrAbsoluteUrl('/img/gallerie/webp/red-marshal-2.webp');
    $shareImageAlt = $metadata['image_alt'] ?? 'Red Marshal, artiste de Dao Family Records';
    $escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
    ob_start();
    ?>
    <!DOCTYPE html>
    <html lang="fr">

    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
        <link rel="icon" type="image/png" sizes="96x96" href="/favicon.png">
        <link rel="icon" type="image/x-icon" sizes="16x16 32x32 48x48" href="/favicon.ico">
        <link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png">
        <link rel="preload" href="/fonts/Anton/anton-latin.woff2" as="font" type="font/woff2" crossorigin>
        <?php foreach (['style.css', 'icons.css', 'site-nav.css', 'footer.css', 'contact.css', ...$stylesheets] as $stylesheet): ?>
            <link rel="stylesheet" href="/css/<?= $escape($stylesheet) ?>?v=<?= filemtime(__DIR__ . '/../css/' . $stylesheet) ?>">
        <?php endforeach; ?>
        <script src="/js/script.js?v=<?= filemtime(__DIR__ . '/../js/script.js') ?>" defer></script>
        <script src="/js/contact.js?v=<?= filemtime(__DIR__ . '/../js/contact.js') ?>" defer></script>
        <?php if ($includeArtistScript): ?>
            <script src="/js/scriptArtist.js?v=<?= filemtime(__DIR__ . '/../js/scriptArtist.js') ?>" defer></script>
        <?php endif; ?>
        <meta name="description" content="<?= $escape($description) ?>">
        <?php if (isset($metadata['robots'])): ?>
            <meta name="robots" content="<?= $escape($metadata['robots']) ?>">
        <?php endif; ?>
        <title><?= $escape($title) ?></title>
        <?php if ($canonical !== null): ?>
            <link rel="canonical" href="<?= $escape($canonical) ?>">
        <?php endif; ?>
        <?php if ($canonical !== null): ?>
            <meta property="og:type" content="website">
            <meta property="og:site_name" content="Dao Family Records">
            <meta property="og:locale" content="fr_FR">
            <meta property="og:url" content="<?= $escape($canonical) ?>">
            <meta property="og:title" content="<?= $escape($title) ?>">
            <meta property="og:description" content="<?= $escape($description) ?>">
            <meta property="og:image" content="<?= $escape($shareImage) ?>">
            <meta property="og:image:alt" content="<?= $escape($shareImageAlt) ?>">
            <meta name="twitter:card" content="summary">
            <meta name="twitter:title" content="<?= $escape($title) ?>">
            <meta name="twitter:description" content="<?= $escape($description) ?>">
            <meta name="twitter:image" content="<?= $escape($shareImage) ?>">
            <meta name="twitter:image:alt" content="<?= $escape($shareImageAlt) ?>">
        <?php endif; ?>
    </head>

    <body>
        <a class="skipLink" href="#main-content">Aller au contenu</a>
        <header class="siteHeader">
            <nav class="siteNavigation" aria-label="Navigation principale">
                <a class="siteBrand" href="/index.php">
                    <img src="/img/1logo_simple_dfr_blanc.png" alt="" width="193" height="327">
                    <span>Dao Family<br>Records</span>
                </a>
                <div class="siteMenu">
                    <ul>
                        <?php foreach ($navigation as [$path, $label, $icon]): ?>
                            <li>
                                <a class="siteNavLink" href="<?= $escape($path) ?>"<?= $currentPath === $path ? ' aria-current="page"' : '' ?>>
                                    <i class="fas <?= $escape($icon) ?>" aria-hidden="true"></i>
                                    <span><?= $escape($label) ?></span>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <div class="siteSocial">
                    <?php foreach (['YouTube', 'Spotify', 'Instagram'] as $platform): ?>
                        <?php $social = $site['social'][$platform]; ?>
                        <a href="<?= $escape($social['url']) ?>" target="_blank" rel="noopener noreferrer" aria-label="<?= $escape($social['label']) ?>">
                            <i class="fab <?= $escape($social['icon']) ?>" aria-hidden="true"></i>
                        </a>
                    <?php endforeach; ?>
                </div>
                <a class="siteBooking" href="<?= $escape($booking[0]) ?>"<?= $currentPath === $booking[0] ? ' aria-current="page"' : '' ?>>
                    <?= $escape($booking[1]) ?>
                </a>
            </nav>
        </header>
        <?php
        return ob_get_clean();
}
?>
