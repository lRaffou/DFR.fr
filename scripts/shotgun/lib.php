<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__ . '/../../model/events-feed.php';

const DFR_SHOTGUN_MAX_REQUESTS = 40;
const DFR_SHOTGUN_MAX_SOURCE_BYTES = 3 * 1024 * 1024;

function shotgunText(mixed $value, int $limit = 12000): string
{
    if (!is_string($value) || strlen($value) > 100000) { throw new RuntimeException('Texte Shotgun absent ou trop volumineux.'); }
    $value = html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $value = preg_replace('~<(script|style)\b[^>]*>.*?</\1>~is', '', $value);
    $value = preg_replace('~<br\s*/?>|</(?:p|li|div)>~i', "\n", $value);
    $text = trim(strip_tags($value));
    $text = preg_replace('/[\p{Z}\t]+/u', ' ', $text);
    $text = preg_replace('/\R{3,}/u', "\n\n", $text ?? '');
    if ($text === null || !preg_match('/\A.{0,' . $limit . '}\z/usD', $text)) {
        throw new RuntimeException('Texte Shotgun invalide ou trop long.');
    }
    return $text;
}

function shotgunCheckSource(string $text): void
{
    if ($text === '' || strlen($text) > DFR_SHOTGUN_MAX_SOURCE_BYTES
        || stripos($text, 'Vercel Security Checkpoint') !== false || str_contains($text, 'AuthenticationRequiredError')) {
        throw new RuntimeException('La source Shotgun est incomplète ou affiche un contrôle d’accès.');
    }
    $header = explode('Markdown Content:', $text, 2)[0];
    if (preg_match('/(?:\A|\R)Warning:[^\r\n]*(?:\b[45]\d{2}\b|cached|cache|incomplete|not (?:be )?fully loaded|captcha|blocked|failed)/iu', $header)) {
        throw new RuntimeException('Reader signale une erreur, un cache de secours ou une source incomplète.');
    }
}

function shotgunStructuredItems(string $text): array
{
    shotgunCheckSource($text);
    $items = [];
    $start = null;
    $depth = 0;
    $quoted = false;
    $escaped = false;
    for ($index = 0, $length = strlen($text); $index < $length; $index++) {
        $character = $text[$index];
        if ($start === null) {
            if (ctype_space($character)) { continue; }
            if ($character !== '{' && $character !== '[') { throw new RuntimeException('La source JSON-LD Shotgun contient du texte inattendu.'); }
            $start = $index;
        }
        if ($quoted) {
            if ($escaped) { $escaped = false; }
            elseif ($character === '\\') { $escaped = true; }
            elseif ($character === '"') { $quoted = false; }
            continue;
        }
        if ($character === '"') { $quoted = true; }
        elseif ($character === '{' || $character === '[') { $depth++; }
        elseif ($character === '}' || $character === ']') { $depth--; }
        if ($depth > 32 || $depth < 0) { throw new RuntimeException('La structure JSON-LD Shotgun est invalide.'); }
        if ($depth !== 0) { continue; }
        try { $pending = [json_decode(substr($text, $start, $index - $start + 1), true, 32, JSON_THROW_ON_ERROR)]; }
        catch (JsonException $error) { throw new RuntimeException('Les données structurées Shotgun sont invalides.'); }
        for ($position = 0; $position < count($pending); $position++) {
            if (count($pending) + count($items) > 100) { throw new RuntimeException('Trop de données structurées Shotgun.'); }
            $item = $pending[$position];
            if (!is_array($item)) { continue; }
            if (array_is_list($item)) { array_push($pending, ...$item); continue; }
            if (isset($item['@type'])) { $items[] = $item; }
            if (is_array($item['@graph'] ?? null)) { array_push($pending, ...array_values($item['@graph'])); }
        }
        $start = null;
    }
    if ($start !== null || $items === []) { throw new RuntimeException('La source JSON-LD Shotgun est vide ou tronquée.'); }
    return $items;
}

function shotgunUpcomingUrls(string $markdown, string $organizerUrl): array
{
    if (!isset(dfrShotgunOrganizers()[$organizerUrl])) { throw new RuntimeException('Organisateur Shotgun inconnu.'); }
    shotgunCheckSource($markdown);
    if (!preg_match('~(?:\A|\R)URL Source: ' . preg_quote($organizerUrl, '~') . '\h*(?:\R|$)~u', $markdown)
        || !preg_match('/\ATitle: ([^\r\n]+)\R/u', $markdown, $title)) {
        throw new RuntimeException('L’identité de la page organisateur Shotgun est absente.');
    }
    $normalizeName = static fn(string $value): string => strtolower(strtr($value, ['œ' => 'oe', 'Œ' => 'OE']));
    if (!str_contains($normalizeName($title[1]), $normalizeName(dfrShotgunOrganizers()[$organizerUrl]))) {
        throw new RuntimeException('Le titre de la page Shotgun ne correspond pas à l’organisateur.');
    }
    $upcomingCount = preg_match_all('/(?:\A|\R)(?:#{1,6}\h*)?Év[èé]nements? à venir\h*(?:\R|$)/u', $markdown, $upcoming, PREG_OFFSET_CAPTURE);
    $pastCount = preg_match_all('/(?:\A|\R)(?:#{1,6}\h*)?Év[èé]nements? passés\h*(?:\R|$)/u', $markdown, $past, PREG_OFFSET_CAPTURE);
    if ($upcomingCount !== 1 || $pastCount !== 1 || $past[0][0][1] <= $upcoming[0][0][1]) {
        throw new RuntimeException('La section des prochaines dates Shotgun est absente ou ambiguë.');
    }
    $begin = $upcoming[0][0][1] + strlen($upcoming[0][0][0]);
    $section = substr($markdown, $begin, $past[0][0][1] - $begin);
    if (preg_match('/(?:\A|\R)\h*(?:\[)?(?:Button:\h*)?(?:Voir plus|Afficher plus|See more|Load more)(?:\]|\h|\R|$)/u', $section)) {
        throw new RuntimeException('La liste Shotgun est paginée. Collecte interrompue pour préserver son exhaustivité.');
    }
    $urls = [];
    preg_match_all('~\]\((https://[^\s)]+|/[^\s)]+)\)~u', $section, $links);
    foreach ($links[1] as $href) {
        if (str_starts_with($href, '/')) { $href = 'https://shotgun.live' . $href; }
        $url = dfrShotgunEventUrl($href);
        if ($url !== null) { $urls[$url] = true; }
        elseif (str_contains($href, '/events/')) { throw new RuntimeException('Une adresse d’événement Shotgun est invalide.'); }
    }
    $empty = preg_match("/Il n['’]y a actuellement aucun év[èé]nement à venir\./u", $section) === 1;
    if (($urls === []) !== $empty) { throw new RuntimeException('La liste des prochaines dates Shotgun est incomplète ou contradictoire.'); }
    return array_keys($urls);
}

function shotgunDate(mixed $value): DateTimeImmutable
{
    if (!is_string($value) || !preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:\.\d{1,6})?(?:Z|[+-]\d{2}:\d{2})$/D', $value)) {
        throw new RuntimeException('Date Shotgun absente, invalide ou sans fuseau.');
    }
    try {
        $date = new DateTimeImmutable($value);
        $errors = DateTimeImmutable::getLastErrors();
        if ($errors !== false && ($errors['warning_count'] || $errors['error_count'])) { throw new Exception(); }
        return $date->setTimezone(new DateTimeZone('UTC'));
    } catch (Exception $error) { throw new RuntimeException('Date Shotgun invalide.'); }
}

function shotgunParseEvent(string $text, string $sourceUrl): array
{
    $sourceUrl = dfrShotgunEventUrl($sourceUrl) ?? throw new RuntimeException('Adresse de fiche Shotgun invalide.');
    $matches = array_values(array_filter(shotgunStructuredItems($text), static fn(array $item): bool =>
        in_array('MusicEvent', (array) ($item['@type'] ?? []), true) || in_array('Event', (array) ($item['@type'] ?? []), true)));
    if (count($matches) !== 1 || dfrShotgunEventUrl($matches[0]['url'] ?? null) !== $sourceUrl) {
        throw new RuntimeException('La fiche Shotgun ne contient pas l’événement demandé.');
    }
    $source = $matches[0];
    $organizers = $source['organizer'] ?? [];
    if (!is_array($organizers)) { throw new RuntimeException('Les crédits organisateur Shotgun sont invalides.'); }
    if (isset($organizers['url'])) { $organizers = [$organizers]; }
    $known = [];
    foreach ($organizers as $organizer) {
        if (is_array($organizer) && is_string($organizer['url'] ?? null) && isset(dfrShotgunOrganizers()[$organizer['url']])) {
            $known[$organizer['url']] = true;
        }
    }
    if (count($known) !== 1) { throw new RuntimeException('L’organisateur de la fiche Shotgun ne correspond pas à DFR.'); }
    $organizerUrl = array_key_first($known);
    $start = shotgunDate($source['startDate'] ?? null);
    $end = shotgunDate($source['endDate'] ?? null);
    if ($end <= $start) { throw new RuntimeException('La fin de l’événement Shotgun précède son début.'); }
    $statuses = [
        'https://schema.org/EventScheduled' => 'scheduled', 'https://schema.org/EventCancelled' => 'cancelled',
        'https://schema.org/EventPostponed' => 'postponed', 'https://schema.org/EventRescheduled' => 'rescheduled',
    ];
    $sourceStatus = $source['eventStatus'] ?? 'https://schema.org/EventScheduled';
    $status = is_string($sourceStatus) ? $statuses[$sourceStatus] ?? null : null;
    if ($status === null) { throw new RuntimeException('Le statut de l’événement Shotgun est inconnu.'); }
    $image = $source['image'] ?? '';
    if (is_array($image)) { $image = $image['url'] ?? $image[0] ?? ''; }
    $location = $source['location'] ?? [];
    if (!is_array($location)) { throw new RuntimeException('Le lieu Shotgun est invalide.'); }
    $venue = shotgunText($location['name'] ?? $location['address']['streetAddress'] ?? '', 500);
    if ($venue === '') { throw new RuntimeException('Le lieu Shotgun est absent.'); }
    $city = shotgunText($location['address']['addressLocality'] ?? '', 200);
    if ($city !== '' && stripos($venue, $city) === false) { $venue .= ' · ' . $city; }
    $performers = [];
    $lineup = $source['performer'] ?? [];
    if (!is_array($lineup)) { throw new RuntimeException('La programmation Shotgun est invalide.'); }
    if (isset($lineup['name'])) { $lineup = [$lineup]; }
    foreach ($lineup as $performer) {
        if (is_array($performer) && is_string($performer['name'] ?? null)) { $performers[] = shotgunText($performer['name'], 200); }
    }
    $date = dfrFeedEventDateLabel($start, $end);
    $event = dfrCleanFeedEvent([
        'project' => dfrShotgunOrganizers()[$organizerUrl], 'organizer' => $organizerUrl,
        'title' => shotgunText($source['name'] ?? '', 500), 'start' => $start->format(DATE_ATOM), 'end' => $end->format(DATE_ATOM),
        'date' => $date, 'venue' => $venue, 'description' => shotgunText($source['description'] ?? ''),
        'lineup' => implode(', ', array_unique($performers)),
        'image' => $image, 'url' => $sourceUrl, 'media' => [], 'status' => $status,
    ]);
    if ($event === null) { throw new RuntimeException('Les champs de la fiche Shotgun ne respectent pas le format DFR.'); }
    return $event;
}

function shotgunCollectEvents(?array $previous, callable $fetch, ?DateTimeImmutable $now = null): array
{
    $now ??= new DateTimeImmutable('now', new DateTimeZone('UTC'));
    $indexed = array_column($previous['events'] ?? [], null, 'url');
    $toRead = [];
    foreach (array_keys(dfrShotgunOrganizers()) as $organizerUrl) {
        try { $urls = shotgunUpcomingUrls($fetch($organizerUrl), $organizerUrl); }
        catch (Throwable $failure) { throw new RuntimeException('Source Shotgun ' . $organizerUrl . ' : ' . $failure->getMessage(), 0, $failure); }
        foreach ($urls as $url) { $toRead[$url] = true; }
    }
    foreach ($indexed as $url => $event) {
        if (shotgunDate($event['end']) >= $now->modify('-7 days')) { $toRead[$url] = true; }
    }
    if (count($toRead) + count(dfrShotgunOrganizers()) > DFR_SHOTGUN_MAX_REQUESTS) {
        throw new RuntimeException('Le budget de collecte Shotgun est dépassé. La version précédente est conservée.');
    }
    foreach (array_keys($toRead) as $url) {
        try { $event = shotgunParseEvent($fetch($url), $url); }
        catch (Throwable $failure) { throw new RuntimeException('Source Shotgun ' . $url . ' : ' . $failure->getMessage(), 0, $failure); }
        $event['media'] = $indexed[$url]['media'] ?? [];
        $indexed[$url] = $event;
    }
    $events = array_values($indexed);
    usort($events, static fn(array $a, array $b): int => strcmp($b['start'], $a['start']) ?: strcmp($a['url'], $b['url']));
    $feed = dfrCleanEventsFeed(['schema_version' => 1, 'generated_at' => $now->setTimezone(new DateTimeZone('UTC'))->format(DATE_ATOM), 'events' => $events]);
    if ($feed === null) { throw new RuntimeException('Le flux événements collecté est invalide.'); }
    return $feed;
}

function shotgunReader(): Closure
{
    if (!extension_loaded('curl')) { throw new RuntimeException('PHP cURL est requis pour la collecte Shotgun.'); }
    $requests = 0;
    $lastStart = 0.0;
    $deadline = hrtime(true) / 1e9 + 480;
    return static function (string $sourceUrl) use (&$requests, &$lastStart, $deadline): string {
        $isOrganizer = isset(dfrShotgunOrganizers()[$sourceUrl]);
        if (!$isOrganizer && dfrShotgunEventUrl($sourceUrl) !== $sourceUrl) {
            throw new RuntimeException('Adresse source Shotgun refusée.');
        }
        $headers = ['X-Cache-Tolerance: 0', 'X-Timeout: 20', 'Accept: text/plain', 'X-Respond-With: ' . ($isOrganizer ? 'markdown' : 'text')];
        if (!$isOrganizer) { $headers[] = 'X-Target-Selector: script[type="application/ld+json"]'; }
        if (++$requests > DFR_SHOTGUN_MAX_REQUESTS) { throw new RuntimeException('Budget de requêtes Shotgun dépassé.'); }
        $wait = max(0, $lastStart + 3.2 - hrtime(true) / 1e9);
        if ($wait > 0) { usleep((int) ceil($wait * 1e6)); }
        $remaining = $deadline - hrtime(true) / 1e9;
        if ($remaining < 1) { throw new RuntimeException('La durée maximale de collecte Shotgun est dépassée.'); }
        $lastStart = hrtime(true) / 1e9;
        $body = '';
        $curl = curl_init('https://r.jina.ai/' . $sourceUrl);
        curl_setopt_array($curl, [
            CURLOPT_FOLLOWLOCATION => false, CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
            CURLOPT_CONNECTTIMEOUT => min(8, (int) ceil($remaining)), CURLOPT_TIMEOUT => min(35, (int) ceil($remaining)),
            CURLOPT_USERAGENT => 'DFR-Shotgun-Sync/1.0 (+https://daofamilyrecords.fr)',
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_WRITEFUNCTION => static function ($handle, string $chunk) use (&$body): int {
                if (strlen($body) + strlen($chunk) > DFR_SHOTGUN_MAX_SOURCE_BYTES) { return 0; }
                $body .= $chunk;
                return strlen($chunk);
            },
        ]);
        if (PHP_OS_FAMILY === 'Windows' && defined('CURLSSLOPT_NATIVE_CA')) { curl_setopt($curl, CURLOPT_SSL_OPTIONS, CURLSSLOPT_NATIVE_CA); }
        $result = curl_exec($curl);
        $status = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        curl_close($curl);
        if ($result === false || $status !== 200) { throw new RuntimeException('Collecte Shotgun interrompue (HTTP ' . $status . ').'); }
        return $body;
    };
}

function shotgunPublishEvents(string $output, array $feed): void
{
    $clean = dfrCleanEventsFeed($feed);
    if ($clean === null) { throw new RuntimeException('Publication du flux Shotgun invalide refusée.'); }
    $temporary = tempnam(dirname($output), '.shotgun-');
    try {
        if (!$temporary || file_put_contents($temporary, json_encode($clean, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . "\n") === false
            || dfrReadEventsFeed($temporary) === null) { throw new RuntimeException('Écriture du flux Shotgun impossible.'); }
        if (DIRECTORY_SEPARATOR === '/' && !chmod($temporary, 0644)) { throw new RuntimeException('Permissions du flux Shotgun impossibles.'); }
        if (!rename($temporary, $output)) { throw new RuntimeException('Remplacement du flux Shotgun impossible.'); }
    } finally { if ($temporary && is_file($temporary)) { unlink($temporary); } }
}

function shotgunSyncFile(string $output, callable $fetch, bool $dryRun = false, ?DateTimeImmutable $now = null): array
{
    $directory = realpath(dirname($output));
    if (!$directory || !is_writable($directory) || basename($output) !== 'events.json' || is_link($output)) {
        throw new InvalidArgumentException('La cible doit être un fichier events.json dans un dossier existant et accessible.');
    }
    $output = $directory . DIRECTORY_SEPARATOR . 'events.json';
    $lockPath = sys_get_temp_dir() . '/dfr-shotgun-' . hash('sha256', strtolower(str_replace('\\', '/', $output))) . '.lock';
    $lock = fopen($lockPath, 'c');
    if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) {
        if ($lock) { fclose($lock); }
        throw new RuntimeException('Une autre collecte Shotgun est déjà en cours.');
    }
    try {
        $previous = dfrReadEventsFeed($output);
        if (is_file($output) && $previous === null) { throw new RuntimeException('Le flux existant est invalide. Rétablir sa dernière version valide avant de relancer.'); }
        $requests = 0;
        $feed = shotgunCollectEvents($previous, static function (string $url) use ($fetch, &$requests): string {
            $requests++;
            return $fetch($url);
        }, $now);
        $changed = $previous === null || $previous['events'] !== $feed['events'];
        if ($changed && !$dryRun) { shotgunPublishEvents($output, $feed); }
        return ['mode' => $dryRun ? 'dry-run' : 'apply', 'requests' => $requests, 'events' => count($feed['events']),
            'changed' => $changed, 'written' => $changed && !$dryRun];
    } finally { fclose($lock); }
}
