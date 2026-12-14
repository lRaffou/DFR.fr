<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/lib.php';

$checks = 0;
function checkShotgun(bool $condition, string $message): void
{
    global $checks;
    if (!$condition) { throw new RuntimeException($message); }
    $checks++;
}
function failsShotgun(callable $action, string $message): void
{
    $failed = false;
    try { $action(); } catch (RuntimeException | InvalidArgumentException $error) { $failed = true; }
    checkShotgun($failed, $message);
}
function venueFixture(string $organizer, array $urls = [], bool $empty = true): string
{
    $structured = json_encode(['@type' => 'EntertainmentBusiness', 'url' => $organizer], JSON_HEX_TAG);
    $content = '';
    foreach ($urls as $url) { $content .= '<a href="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '">Une soirée</a>'; }
    if ($urls === [] && $empty) { $content = "<p>Il n'y a actuellement aucun évènement à venir.</p>"; }
    return '<html><head><title>Shotgun</title><script type="application/ld+json">' . $structured . '</script></head><body>'
        . '<div><h2>Évènements à venir</h2>' . $content . '</div>'
        . '<div><h2>Évènements passés</h2><a href="/fr/events/archive-ancienne">Archive</a></div></body></html>';
}
function eventFixture(array $event): string
{
    return '<html><head><title>Édition DFR</title><script type="application/ld+json">'
        . json_encode($event, JSON_THROW_ON_ERROR | JSON_HEX_TAG | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
        . '</script></head><body><h1>Édition DFR</h1></body></html>';
}

$red = 'https://shotgun.live/fr/venues/the-red-night';
$coeur = 'https://shotgun.live/fr/venues/c-oe-ur-meurtri-by-dj-babe';
$url = 'https://shotgun.live/fr/events/edition-dfr-test';
$now = new DateTimeImmutable('2026-12-14T12:00:00Z');
$source = [
    '@context' => 'https://schema.org', '@type' => 'MusicEvent', 'name' => 'Édition DFR', 'url' => $url,
    'startDate' => '2026-12-20T20:00:00.000Z', 'endDate' => '2026-12-21T03:00:00.000Z',
    'eventStatus' => 'https://schema.org/EventScheduled',
    'organizer' => ['@type' => 'LocalBusiness', 'url' => $red, 'name' => 'The Red Night'],
    'location' => ['@type' => 'Place', 'name' => 'Lieu de test', 'address' => ['addressLocality' => 'Toulouse']],
    'description' => '<p>Programme <strong>DFR</strong>.</p><script>NE_PAS_AFFICHER</script>',
    'image' => 'https://assets.shotgun.live/image/upload/c_limit,w_1200,h_630,f_jpg,q_auto:good/production/artworks/test.png',
    'performer' => [['@type' => 'MusicGroup', 'name' => 'Artiste DFR']],
];
$emptySources = [$red => venueFixture($red), $coeur => venueFixture($coeur)];
$fetchEmpty = static fn(string $target): string => $emptySources[$target] ?? throw new RuntimeException('Fiche inattendue.');

checkShotgun(shotgunUpcomingUrls($emptySources[$red], $red) === [], 'Une section vide explicite est reconnue et les archives ne sont pas importées.');
$discovery = venueFixture($red, ['/en/events/edition-dfr-test?utm_source=public', $url]);
checkShotgun(shotgunUpcomingUrls($discovery, $red) === [$url], 'Les adresses publiques sont normalisées et dédupliquées.');
failsShotgun(fn() => shotgunUpcomingUrls(venueFixture($coeur), $red), 'Une autre identité organisateur est refusée.');
failsShotgun(fn() => shotgunUpcomingUrls(venueFixture($red, [], false), $red), 'Une liste incomplète ne vaut pas absence de nouvelles dates.');
failsShotgun(fn() => shotgunUpcomingUrls(str_replace('Évènements à venir', 'Chargement', venueFixture($red)), $red), 'Une section manquante est refusée.');
failsShotgun(fn() => shotgunUpcomingUrls(venueFixture($red, ['https://evil.example/fr/events/edition-dfr-test']), $red), 'Une adresse de fiche externe est refusée.');
failsShotgun(fn() => shotgunUpcomingUrls(str_replace('</h2>', '</h2><button>Voir plus</button>', $discovery), $red), 'Une liste paginée est refusée pour éviter une collecte partielle.');
failsShotgun(fn() => shotgunUpcomingUrls(str_replace('<title>Shotgun</title>', '<title>Vercel Security Checkpoint</title>', $emptySources[$red]), $red), 'Un checkpoint servi en faux HTTP 200 est refusé.');
failsShotgun(fn() => shotgunUpcomingUrls(str_replace('</h2>', "</h2><p>Il n'y a actuellement aucun évènement à venir.</p>", $discovery), $red), 'Une source contradictoire est refusée.');
failsShotgun(fn() => shotgunDocument(str_repeat('x', DFR_SHOTGUN_MAX_HTML_BYTES + 1)), 'Une réponse trop volumineuse est refusée.');

$parsed = shotgunParseEvent(eventFixture($source), $url);
checkShotgun($parsed['organizer'] === $red && $parsed['project'] === 'The Red Night' && $parsed['url'] === $url, 'L’identité de la fiche est vérifiée et détermine le projet.');
checkShotgun($parsed['start'] === '2026-12-20T20:00:00+00:00' && $parsed['end'] === '2026-12-21T03:00:00+00:00', 'Les dates avec millisecondes et fuseau sont normalisées en UTC.');
checkShotgun(str_contains($parsed['date'], '21h00') && str_contains($parsed['date'], '04h00'), 'Les horaires affichés utilisent Europe/Paris.');
checkShotgun(!str_contains($parsed['description'], '<') && !str_contains($parsed['description'], 'NE_PAS_AFFICHER') && str_contains($parsed['description'], 'DFR'), 'Les descriptions deviennent du texte sans scripts.');
checkShotgun(shotgunText('&lt;strong&gt;DFR&lt;/strong&gt;&lt;script&gt;À retirer&lt;/script&gt;') === 'DFR', 'Les balises encodées sont également nettoyées.');
checkShotgun($parsed['lineup'] === 'Artiste DFR', 'La programmation reprend les artistes crédités.');
$withoutPerformers = $source; unset($withoutPerformers['performer']);
checkShotgun(shotgunParseEvent(eventFixture($withoutPerformers), $url)['lineup'] === '', 'Une programmation absente reste vide.');
checkShotgun(shotgunParseEvent(eventFixture(['@graph' => [$source]]), $url)['url'] === $url, 'Une fiche JSON-LD dans un graphe est reconnue.');
foreach (['EventCancelled' => 'cancelled', 'EventPostponed' => 'postponed', 'EventRescheduled' => 'rescheduled'] as $schemaStatus => $status) {
    checkShotgun(shotgunParseEvent(eventFixture(array_replace($source, ['eventStatus' => 'https://schema.org/' . $schemaStatus])), $url)['status'] === $status, 'Le statut explicite est conservé : ' . $status);
}
foreach ([
    ['url' => 'https://evil.example/fr/events/edition-dfr-test'],
    ['organizer' => ['url' => 'https://shotgun.live/fr/venues/autre-organisateur']],
    ['organizer' => 'organisateur invalide'],
    ['organizer' => [['url' => ['https://shotgun.live/fr/venues/the-red-night']]]],
    ['startDate' => '2026-12-20T20:00:00'],
    ['startDate' => '2026-02-31T20:00:00Z'],
    ['endDate' => '2026-12-01T20:00:00Z'],
    ['eventStatus' => 'https://schema.org/StatutInconnu'],
    ['eventStatus' => ['https://schema.org/EventScheduled']],
    ['image' => 'https://assets.shotgun.live.evil.example/image/upload/test.png'],
    ['image' => 'https://res.cloudinary.com/autre-compte/image/upload/test.png'],
    ['location' => []], ['name' => []],
] as $invalid) {
    failsShotgun(fn() => shotgunParseEvent(eventFixture(array_replace($source, $invalid)), $url), 'Les champs source invalides sont refusés.');
}

$feed = shotgunCollectEvents(null, $fetchEmpty, $now);
checkShotgun($feed['events'] === [] && $feed['generated_at'] === '2026-12-14T12:00:00+00:00', 'Deux sources vides confirmées produisent un premier flux vide daté.');
$previous = ['schema_version' => 1, 'generated_at' => '2026-12-13T12:00:00Z', 'events' => [$parsed]];
$cancelled = array_replace($source, ['eventStatus' => 'https://schema.org/EventCancelled']);
$calls = [];
$fetchCancelled = static function (string $target) use (&$calls, $emptySources, $cancelled, $url): string {
    $calls[] = $target;
    return $target === $url ? eventFixture($cancelled) : $emptySources[$target];
};
$updated = shotgunCollectEvents($previous, $fetchCancelled, $now);
checkShotgun(count($calls) === 3 && $updated['events'][0]['status'] === 'cancelled', 'Une fiche future disparue de la liste reste relue et son annulation est reconnue.');
$old = array_replace($source, ['startDate' => '2026-10-01T18:00:00Z', 'endDate' => '2026-10-02T03:00:00Z']);
$oldEvent = shotgunParseEvent(eventFixture($old), $url);
$oldFeed = array_replace($previous, ['events' => [$oldEvent]]);
checkShotgun(shotgunCollectEvents($oldFeed, $fetchEmpty, $now)['events'] === [$oldEvent], 'Une archive ancienne est conservée sans nouvel appel de fiche.');
$recent = array_replace($source, ['startDate' => '2026-12-10T18:00:00Z', 'endDate' => '2026-12-11T03:00:00Z']);
$recentEvent = shotgunParseEvent(eventFixture($recent), $url);
$recentFeed = array_replace($previous, ['events' => [$recentEvent]]);
checkShotgun(shotgunCollectEvents($recentFeed, $fetchCancelled, $now)['events'][0]['status'] === 'cancelled', 'Une édition terminée depuis moins de sept jours reste vérifiée.');
$tooMany = array_map(static fn(int $index): string => 'https://shotgun.live/fr/events/test-' . $index, range(1, DFR_SHOTGUN_MAX_REQUESTS));
failsShotgun(fn() => shotgunCollectEvents(null, static fn(string $target): string => $target === $red ? venueFixture($red, $tooMany) : venueFixture($coeur), $now), 'Un dépassement du budget est refusé avant la lecture des fiches.');
$atBudget = array_slice($tooMany, 0, DFR_SHOTGUN_MAX_REQUESTS - 2);
$budgetCalls = 0;
$budgetFeed = shotgunCollectEvents(null, static function (string $target) use ($red, $coeur, $atBudget, $source, &$budgetCalls): string {
    $budgetCalls++;
    return match ($target) {
        $red => venueFixture($red, $atBudget), $coeur => venueFixture($coeur),
        default => eventFixture(array_replace($source, ['url' => $target])),
    };
}, $now);
checkShotgun($budgetCalls === DFR_SHOTGUN_MAX_REQUESTS && count($budgetFeed['events']) === count($atBudget), 'Le budget maximal autorisé est entièrement exploitable.');

$directory = sys_get_temp_dir() . '/dfr-shotgun-test-' . bin2hex(random_bytes(6));
if (!mkdir($directory, 0700)) { throw new RuntimeException('Dossier de test indisponible.'); }
$output = $directory . '/events.json';
$lockPath = sys_get_temp_dir() . '/dfr-shotgun-' . hash('sha256', strtolower(str_replace('\\', '/', realpath($directory) . DIRECTORY_SEPARATOR . 'events.json'))) . '.lock';
try {
    $report = shotgunSyncFile($output, $fetchEmpty, true, $now);
    checkShotgun($report['changed'] && !$report['written'] && !is_file($output), 'La simulation ne crée aucun flux.');
    $report = shotgunSyncFile($output, $fetchEmpty, false, $now);
    checkShotgun($report['written'] && dfrReadEventsFeed($output)['events'] === [], 'Le premier passage réel publie atomiquement un flux vide validé.');
    $before = file_get_contents($output);
    $report = shotgunSyncFile($output, $fetchEmpty, false, $now->modify('+1 day'));
    checkShotgun(!$report['changed'] && !$report['written'] && file_get_contents($output) === $before, 'Un passage sans changement conserve octets et date de publication.');

    $fetchNew = static fn(string $target): string => match ($target) {
        $red => venueFixture($red, [$url]), $coeur => venueFixture($coeur), $url => eventFixture($source),
        default => throw new RuntimeException('Fiche inattendue.'),
    };
    $report = shotgunSyncFile($output, $fetchNew, false, $now);
    checkShotgun($report['requests'] === 3 && $report['events'] === 1 && $report['written'], 'Une nouvelle édition entre dans le flux après validation des deux organisateurs.');
    $before = file_get_contents($output);
    checkShotgun(!shotgunSyncFile($output, $fetchNew, false, $now->modify('+1 day'))['written'] && file_get_contents($output) === $before, 'Une relecture identique ne republie pas une édition.');
    failsShotgun(fn() => shotgunSyncFile($output, static fn(string $target): string => $target === $red ? venueFixture($red) : throw new RuntimeException('Panne synthétique.'), false, $now), 'Une panne de source fait échouer toute la synchronisation.');
    checkShotgun(file_get_contents($output) === $before, 'La panne conserve intégralement le dernier flux valide.');
    failsShotgun(fn() => shotgunPublishEvents($output, ['schema_version' => 0]), 'Une publication invalide est refusée.');
    checkShotgun(file_get_contents($output) === $before, 'Un flux invalide ne remplace pas le fichier existant.');

    $reentrantWasBlocked = false;
    shotgunSyncFile($output, static function (string $target) use ($output, $fetchNew, $now, &$reentrantWasBlocked): string {
        if (!$reentrantWasBlocked) {
            try { shotgunSyncFile($output, $fetchNew, true, $now); }
            catch (RuntimeException $error) { $reentrantWasBlocked = str_contains($error->getMessage(), 'déjà en cours'); }
        }
        return $fetchNew($target);
    }, true, $now);
    checkShotgun($reentrantWasBlocked, 'Le verrou bloque une collecte simultanée sur la même cible.');
    failsShotgun(fn() => shotgunSyncFile($directory . '/autre.json', $fetchEmpty), 'Une cible inattendue est refusée.');
} finally {
    foreach ([$output, $lockPath] as $path) { if (is_file($path)) { unlink($path); } }
    rmdir($directory);
}

$captureDirectory = __DIR__ . '/../../.deploy/shotgun-source-check';
if (is_file($captureDirectory . '/red-night-html.txt') && is_file($captureDirectory . '/coeur-meurtri-html.txt') && is_file($captureDirectory . '/event-html.txt')) {
    checkShotgun(shotgunUpcomingUrls(file_get_contents($captureDirectory . '/red-night-html.txt'), $red) === [], 'La capture réelle The Red Night confirme zéro prochaine date.');
    checkShotgun(shotgunUpcomingUrls(file_get_contents($captureDirectory . '/coeur-meurtri-html.txt'), $coeur) === [], 'La capture réelle Cœur Meurtri confirme zéro prochaine date.');
    $actual = shotgunParseEvent(file_get_contents($captureDirectory . '/event-html.txt'), 'https://shotgun.live/fr/events/the-red-night-open-air-gratuit');
    checkShotgun($actual['organizer'] === $red && $actual['venue'] === 'Parc des Merlettes · Toulouse'
        && $actual['start'] === '2026-08-07T13:30:00+00:00' && str_contains($actual['date'], '15h30'), 'La fiche historique réelle fournit organisateur, lieu et dates avec conversion Paris.');
}
echo "$checks contrôles producteur Shotgun réussis.\n";
