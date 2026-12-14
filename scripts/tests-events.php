<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/../model/event-calendar.php';
require __DIR__ . '/../view/viewEvenement.php';
require __DIR__ . '/../components/next-event.php';
$checks = 0;
function checkEvent(bool $condition, string $message): void
{
    global $checks;
    if (!$condition) { throw new RuntimeException($message); }
    $checks++;
}
$overnight = ['start' => '2026-12-31T18:00:00+01:00', 'end' => '2027-01-01T05:00:00+01:00'];
$later = ['start' => '2027-02-01T18:00:00+01:00', 'end' => '2027-02-02T05:00:00+01:00'];
$during = dfrEventCalendar([$later, $overnight], new DateTimeImmutable('2027-01-01T01:00:00+01:00'));
checkEvent(count($during['upcoming']) === 2 && !$during['past'], 'Une soirée reste active après minuit.');
checkEvent($during['upcoming'][0] === $overnight, 'Les dates à venir sont classées de la plus proche à la plus lointaine.');
$atEnd = dfrEventCalendar([$overnight], new DateTimeImmutable('2027-01-01T04:00:00Z'));
checkEvent(count($atEnd['past']) === 1 && !$atEnd['upcoming'], 'Archivage à la fin, en tenant compte du fuseau.');
$after = dfrEventCalendar([$overnight, $later], new DateTimeImmutable('2027-03-01T00:00:00+01:00'));
checkEvent($after['past'][0] === $later, 'Les archives présentent la plus récente en premier.');
$confirmed = $overnight + [
    'project' => 'The Red Night',
    'title' => 'Édition Nuit & Jour',
    'date' => '31 décembre 2026 – 1er janvier 2027',
    'venue' => 'Full House · Toulouse',
    'url' => 'https://shotgun.live/fr/events/test-dfr',
];
$second = $later + array_replace($confirmed, ['title' => 'Autre date']);
$preview = renderNextDfrEvent([$second, $confirmed], new DateTimeImmutable('2026-11-15T12:00:00+01:00'));
checkEvent(str_contains($preview, 'Édition Nuit &amp; Jour') && !str_contains($preview, 'Autre date')
    && str_contains($preview, 'Full House · Toulouse') && str_contains($preview, 'Voir sur Shotgun'),
    'L’accueil présente uniquement la date confirmée la plus proche avec le lieu et la billetterie.');
$livePreview = renderNextDfrEvent([$confirmed], new DateTimeImmutable('2027-01-01T01:00:00+01:00'));
checkEvent(str_contains($livePreview, 'En ce moment'), 'L’accueil garde la soirée en cours après minuit.');
checkEvent(renderNextDfrEvent([$confirmed], new DateTimeImmutable('2027-01-01T04:00:00Z')) === '',
    'Le rendez-vous disparaît à l’heure de fin.');
checkEvent(renderNextDfrEvent([]) === '', 'L’accueil omet le bloc en l’absence de date confirmée.');
$events = require __DIR__ . '/../model/events.php';
foreach ($events as $event) {
    checkEvent(new DateTimeImmutable($event['end']) > new DateTimeImmutable($event['start']), 'Dates cohérentes : ' . $event['title']);
    checkEvent(file_exists(__DIR__ . '/..' . $event['image']), 'Affiche présente : ' . $event['title']);
    $html = renderEventArchiveCard($event, true);
    checkEvent(!str_contains($html, 'Réserver') && str_contains($html, 'Archive'), 'Aucune réservation sur une archive.');
}

$newEvent = [
    'organizer' => 'https://shotgun.live/fr/venues/the-red-night', 'project' => 'The Red Night',
    'title' => 'Nouvelle édition & live',
    'start' => '2027-01-15T20:00:00+01:00', 'end' => '2027-01-16T04:00:00+01:00',
    'date' => '15–16 janvier 2027', 'venue' => 'Lieu de test · Toulouse',
    'description' => 'Une description publique.', 'lineup' => 'Artiste de test',
    'image' => 'https://assets.shotgun.live/image/upload/c_limit,w_1200,h_630,f_jpg,q_auto:good/production/artworks/test.png',
    'url' => 'https://shotgun.live/en/events/edition-test-2027?utm_source=source#tickets',
    'media' => [], 'status' => 'scheduled',
];
$document = ['schema_version' => 1, 'generated_at' => '2026-12-14T12:00:00Z', 'events' => [$newEvent]];
$clean = dfrCleanEventsFeed($document);
checkEvent($clean !== null && $clean['events'][0]['url'] === 'https://shotgun.live/fr/events/edition-test-2027',
    'Les liens localisés et leurs paramètres donnent une seule URL canonique.');
checkEvent($clean['events'][0]['date'] === '15/01/2027 20h00 – 16/01/2027 04h00',
    'Le libellé de date correspond aux horaires validés dans le fuseau de Paris.');
checkEvent(str_contains($clean['events'][0]['thumbnail'], 'c_limit,w_640,h_960,f_auto,q_auto/')
    && str_contains($clean['events'][0]['mobile_thumbnail'], 'c_limit,w_360,h_540,f_auto,q_auto/')
    && str_ends_with($clean['events'][0]['thumbnail'], '/production/artworks/test.png'),
    'Les miniatures adaptent le poids de l’affiche sans recadrer le fichier source.');
$croppedPoster = 'https://assets.shotgun.live/image/upload/c_fill,w_300,h_300/production/artworks/test.png';
checkEvent(dfrShotgunPosterThumbnail($croppedPoster, 360, 540) === $croppedPoster,
    'Une transformation de cadrage inconnue reste intacte.');
checkEvent(dfrCleanFeedEvent(array_diff_key($newEvent, ['status' => true]))['status'] === 'scheduled',
    'Le statut absent reste compatible avec une date planifiée.');

$invalidEvents = [
    ['organizer' => 'https://shotgun.live/fr/venues/autre-organisateur'],
    ['project' => 'Cœur Meurtri'],
    ['url' => 'https://shotgun.live.evil.test/fr/events/test'],
    ['url' => 'https://user@shotgun.live/fr/events/test'],
    ['url' => 'https://shotgun.live/fr/venues/the-red-night'],
    ['image' => 'https://example.com/image.jpg'],
    ['image' => 'https://res.cloudinary.com/autre-compte/image/upload/test.jpg'],
    ['image' => 'https://user@assets.shotgun.live/image/upload/production/test.png'],
    ['start' => '2027-02-30T12:00:00+01:00'],
    ['start' => '2027-01-15T20:00:00'],
    ['end' => '2027-01-15T19:00:00+01:00'],
    ['status' => 'inconnu'],
    ['description' => str_repeat('a', 50001)],
    ['media' => ['Lien' => 'javascript:alert(1)']],
];
foreach ($invalidEvents as $invalid) {
    checkEvent(dfrCleanFeedEvent(array_replace($newEvent, $invalid)) === null,
        'Champ externe invalide rejeté : ' . array_key_first($invalid));
}
checkEvent(dfrCleanEventsFeed(array_replace($document, ['schema_version' => 2])) === null
    && dfrCleanEventsFeed(array_replace($document, ['generated_at' => 'hier'])) === null
    && dfrCleanEventsFeed(array_replace($document, ['events' => ['invalide']])) === null,
    'La version, la génération et toutes les entrées du document sont contrôlées.');
$duplicate = array_replace($newEvent, ['url' => 'https://shotgun.live/fr/events/edition-test-2027']);
checkEvent(count(dfrCleanEventsFeed(array_replace($document, ['events' => [$newEvent, $duplicate]]))['events']) === 1,
    'Les doublons du flux sont normalisés avant la fusion.');

$feedFile = tempnam(sys_get_temp_dir(), 'dfr_events_');
if ($feedFile === false) { throw new RuntimeException('Fichier de test indisponible.'); }
try {
    checkEvent(dfrEvents($feedFile . '.missing') === $events, 'Sans fichier automatique, toutes les archives éditoriales restent disponibles.');
    file_put_contents($feedFile, json_encode($document, JSON_THROW_ON_ERROR));
    $merged = dfrEvents($feedFile);
    checkEvent(count($merged) === count($events) + 1, 'Une nouvelle édition complète les archives existantes.');
    $newCalendar = dfrEventCalendar($merged, new DateTimeImmutable('2026-12-14T12:00:00+01:00'));
    checkEvent(count($newCalendar['upcoming']) === 1 && count($newCalendar['past']) === count($events),
        'Le nouveau flux alimente les prochaines dates sans perdre l’historique.');
    checkEvent(str_contains(renderNextDfrEvent($merged, new DateTimeImmutable('2026-12-14T12:00:00+01:00')), 'Nouvelle édition &amp; live'),
        'L’accueil utilise la même nouvelle date que le calendrier.');

    $editorial = $events[1];
    $updated = array_replace($newEvent, [
        'organizer' => 'https://shotgun.live/fr/venues/c-oe-ur-meurtri-by-dj-babe',
        'project' => $editorial['project'], 'url' => str_replace('/fr/', '/en/', $editorial['url']),
        'title' => 'Titre automatique', 'description' => 'Description automatique', 'lineup' => 'Crédits automatiques',
        'venue' => 'Nouveau lieu · Toulouse', 'status' => 'rescheduled', 'date' => 'Date mise à jour',
    ]);
    file_put_contents($feedFile, json_encode(array_replace($document, ['events' => [$updated, $newEvent]]), JSON_THROW_ON_ERROR));
    $merged = dfrEvents($feedFile);
    $edition = array_values(array_filter($merged, static fn(array $event): bool => $event['url'] === $editorial['url']))[0];
    checkEvent(count($merged) === count($events) + 1 && $edition['title'] === $editorial['title']
        && $edition['description'] === $editorial['description'] && $edition['lineup'] === $editorial['lineup'],
        'Une édition connue conserve ses textes et crédits éditoriaux sans doublon.');
    checkEvent($edition['image'] === $editorial['image'] && $edition['media'] === $editorial['media']
        && $edition['thumbnail'] === $editorial['thumbnail'] && $edition['mobile_thumbnail'] === $editorial['mobile_thumbnail'],
        'Les photos, miniatures, cadrages et retours en images éditoriaux sont conservés.');
    checkEvent($edition['start'] === $updated['start'] && $edition['end'] === $updated['end']
        && $edition['date'] === $clean['events'][0]['date'] && $edition['venue'] === $updated['venue'] && $edition['status'] === 'rescheduled',
        'Une mise à jour source actualise dates, lieu et statut.');

    $sameTime = array_replace($updated, [
        'start' => (new DateTimeImmutable($editorial['start']))->setTimezone(new DateTimeZone('UTC'))->format(DATE_ATOM),
        'end' => (new DateTimeImmutable($editorial['end']))->setTimezone(new DateTimeZone('UTC'))->format(DATE_ATOM),
    ]);
    file_put_contents($feedFile, json_encode(array_replace($document, ['events' => [$sameTime]]), JSON_THROW_ON_ERROR));
    $unchanged = array_values(array_filter(dfrEvents($feedFile), static fn(array $event): bool => $event['url'] === $editorial['url']))[0];
    checkEvent($unchanged['date'] === $editorial['date'], 'Un simple changement de fuseau conserve la date éditoriale.');

    $withoutThumbnail = array_values(array_filter($events, static fn(array $event): bool => !isset($event['thumbnail'])
        && str_contains($event['url'], '/events/coeur-meurtri-by-dj-babe-full-house-2')))[0];
    $withoutThumbnailSource = array_replace($updated, ['url' => $withoutThumbnail['url']]);
    file_put_contents($feedFile, json_encode(array_replace($document, ['events' => [$withoutThumbnailSource]]), JSON_THROW_ON_ERROR));
    $samePoster = array_values(array_filter(dfrEvents($feedFile), static fn(array $event): bool => $event['url'] === $withoutThumbnail['url']))[0];
    checkEvent(!isset($samePoster['thumbnail']) && $samePoster['image'] === $withoutThumbnail['image']
        && $samePoster['mobile_thumbnail'] === $withoutThumbnail['mobile_thumbnail'],
        'Une affiche éditoriale sans miniature ordinateur garde son repli local et son cadrage mobile.');

    foreach (['cancelled' => 'Annulé', 'postponed' => 'Reporté'] as $status => $label) {
        $inactive = array_replace($newEvent, ['status' => $status]);
        $calendar = dfrEventCalendar([$inactive], new DateTimeImmutable('2026-12-14T12:00:00+01:00'));
        checkEvent(!$calendar['upcoming'] && count($calendar['past']) === 1, 'Édition ' . $label . ' classée en archive.');
        checkEvent(renderNextDfrEvent([$inactive], new DateTimeImmutable('2026-12-14T12:00:00+01:00')) === '',
            'Édition ' . $label . ' exclue du prochain rendez-vous.');
        checkEvent(str_contains(renderEventArchiveCard($inactive, true), '<strong>' . $label . '</strong>'),
            'Statut ' . $label . ' explicite sur la carte d’archive.');
    }
    $rescheduled = array_replace($newEvent, ['status' => 'rescheduled']);
    checkEvent(str_contains(renderEventArchiveCard($rescheduled, false), 'Date modifiée')
        && str_contains(renderNextDfrEvent([$rescheduled], new DateTimeImmutable('2026-12-14T12:00:00+01:00')), 'Date modifiée'),
        'La nouvelle date confirmée garde un statut de modification dans la page et sur l’accueil.');

    file_put_contents($feedFile, '{invalide');
    checkEvent(dfrEvents($feedFile) === $events, 'Un JSON corrompu rétablit les archives éditoriales.');
    file_put_contents($feedFile, json_encode(array_replace($document, ['events' => [array_replace($newEvent, ['image' => 'javascript:alert(1)'])]]), JSON_THROW_ON_ERROR));
    checkEvent(dfrEvents($feedFile) === $events, 'Une entrée invalide interdit tout le document automatique.');
    file_put_contents($feedFile, str_repeat('a', 5 * 1024 * 1024 + 1));
    checkEvent(dfrReadEventsFeed($feedFile) === null, 'Un fichier surdimensionné est rejeté avant décodage.');
} finally {
    unlink($feedFile);
}
echo "$checks contrôles événements réussis.\n";
