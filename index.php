<?php
require __DIR__ . '/components/next-event.php';
require_once __DIR__ . '/model/events-feed.php';
require __DIR__ . '/view/viewHeader.php';
require __DIR__ . '/view/viewAcceuil.php';
require __DIR__ . '/view/viewFooter.php';

$nextEvent = renderNextDfrEvent(dfrEvents());
$stylesheets = ['home.css', 'artist-profile.css'];
if ($nextEvent !== '') {
    $stylesheets[] = 'next-event.css';
}
echo renderHeader(includeArtistScript: true, metadata: [
    'canonical' => dfrAbsoluteUrl('/'),
    'description' => 'Dao Family Records, label électronique à Toulouse. Écoutez nos artistes, découvrez les dernières sorties et retrouvez The Red Night et Cœur Meurtri.',
], stylesheets: $stylesheets);
echo renderAcceuil($nextEvent);
echo renderFooter();
