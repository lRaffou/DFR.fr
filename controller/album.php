<?php
require __DIR__ . '/../view/viewHeader.php';
require __DIR__ . '/../view/viewAlbum.php';
require __DIR__ . '/../view/viewFooter.php';

$selection = dfrCatalogueSelection(
    require __DIR__ . '/../model/releases.php',
    require __DIR__ . '/../model/artists.php',
    $_GET
);
$parameters = $selection['filters'];
$page = $selection['pagination']['page'];
if ($page > 1) { $parameters['page'] = $page; }
$canonicalPath = '/controller/album.php' . ($parameters ? '?' . http_build_query($parameters) : '');
$title = 'Sorties';
$description = 'Les singles, EP et albums des artistes Dao Family Records, du plus récent au plus ancien. Écoutez les sorties du label sur Spotify.';
if ($selection['artist'] !== '') {
    $artistName = $selection['artists'][$selection['artist']]['name'];
    $title = 'Sorties de ' . $artistName;
    $description = 'Retrouvez les singles, EP et albums de ' . $artistName . ' dans le catalogue Dao Family Records et écoutez-les sur Spotify.';
}
if (isset($selection['filters']['collaborations'])) {
    $title = $selection['artist'] !== '' ? 'Collaborations de ' . $artistName : 'Collaborations';
    $description = 'Les sorties en collaboration ' . ($selection['artist'] !== '' ? 'de ' . $artistName : 'des artistes Dao Family Records')
        . '. Écoutez les singles, EP et albums du catalogue DFR sur Spotify.';
}
if ($page > 1) {
    $title .= ' — Page ' . $page;
    $description .= ' Page ' . $page . ' du catalogue.';
}
$metadata = ['canonical' => dfrAbsoluteUrl($canonicalPath), 'description' => $description];
if ($selection['count'] === 0) { $metadata['robots'] = 'noindex, follow'; }

echo renderHeader($title . ' | Dao Family Records', metadata: $metadata, stylesheets: ['catalogue-filters.css']);
echo renderAlbum($selection);
echo renderFooter();
