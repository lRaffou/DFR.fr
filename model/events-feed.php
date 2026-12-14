<?php
declare(strict_types=1);

function dfrShotgunOrganizers(): array
{
    $organizers = [];
    foreach (require __DIR__ . '/projects.php' as $project) {
        if (isset($project['links']['Shotgun'])) {
            $organizers[$project['links']['Shotgun']] = $project['name'];
        }
    }
    return $organizers;
}

function dfrShotgunEventUrl(mixed $url): ?string
{
    if (!is_string($url) || strlen($url) > 2048 || filter_var($url, FILTER_VALIDATE_URL) === false) { return null; }
    $parts = parse_url($url);
    if (($parts['scheme'] ?? '') !== 'https' || !in_array(strtolower($parts['host'] ?? ''), ['shotgun.live', 'www.shotgun.live'], true)
        || isset($parts['user']) || isset($parts['pass']) || isset($parts['port'])
        || preg_match('~\A/(?:[a-z]{2}(?:-[a-z]{2})?/)?events/([A-Za-z0-9][A-Za-z0-9_-]{0,299})/?\z~D', $parts['path'] ?? '', $match) !== 1) {
        return null;
    }
    return 'https://shotgun.live/fr/events/' . $match[1];
}

function dfrFeedEventTime(mixed $value): ?DateTimeImmutable
{
    if (!is_string($value)
        || preg_match('~\A\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:Z|[+-](?:[01]\d|2[0-3]):[0-5]\d)\z~D', $value) !== 1) {
        return null;
    }
    $date = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i:sP', $value);
    $errors = DateTimeImmutable::getLastErrors();
    return $date !== false && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))
        ? $date : null;
}

function dfrFeedHttpsUrlValid(mixed $url, array $hosts): bool
{
    if (!is_string($url) || strlen($url) > 4096 || filter_var($url, FILTER_VALIDATE_URL) === false) { return false; }
    $parts = parse_url($url);
    return ($parts['scheme'] ?? '') === 'https' && in_array(strtolower($parts['host'] ?? ''), $hosts, true)
        && !isset($parts['user']) && !isset($parts['pass']) && !isset($parts['port']);
}

function dfrFeedEventDateLabel(DateTimeImmutable $start, DateTimeImmutable $end): string
{
    $paris = new DateTimeZone('Europe/Paris');
    return $start->setTimezone($paris)->format('d/m/Y H\hi') . ' – ' . $end->setTimezone($paris)->format('d/m/Y H\hi');
}

function dfrShotgunPosterValid(mixed $url): bool
{
    if ($url === '/img/1logo_simple_dfr_blanc.png') { return true; }
    if (!dfrFeedHttpsUrlValid($url, ['assets.shotgun.live', 'res.cloudinary.com'])) { return false; }
    $parts = parse_url($url);
    $prefix = strtolower($parts['host']) === 'assets.shotgun.live' ? '/image/upload/' : '/shotgun/image/upload/';
    return str_starts_with($parts['path'] ?? '', $prefix) && strlen($parts['path']) > strlen($prefix);
}

function dfrShotgunPosterThumbnail(string $url, int $width, int $height): string
{
    $marker = '/image/upload/';
    $position = strpos($url, $marker);
    if ($position === false) { return $url; }
    $prefix = substr($url, 0, $position + strlen($marker));
    $resource = substr($url, $position + strlen($marker));
    $segments = explode('/', $resource, 2);
    $parameter = '(?:c_limit|w_\d+|h_\d+|f_(?:auto|jpg|webp|png)|q_auto(?::[a-z]+)?)';
    if (isset($segments[1]) && str_contains($segments[0], 'c_limit')
        && preg_match('~\A' . $parameter . '(?:,' . $parameter . ')*\z~D', $segments[0]) === 1) {
        $resource = $segments[1];
    } elseif (!str_starts_with($resource, 'production/') && preg_match('~\Av\d+/~D', $resource) !== 1) {
        return $url;
    }
    return $prefix . 'c_limit,w_' . $width . ',h_' . $height . ',f_auto,q_auto/' . $resource;
}

function dfrCleanFeedEvent(array $event): ?array
{
    $organizers = dfrShotgunOrganizers();
    $organizer = $event['organizer'] ?? null;
    if (!is_string($organizer) || !isset($organizers[$organizer]) || ($event['project'] ?? null) !== $organizers[$organizer]) { return null; }
    $url = dfrShotgunEventUrl($event['url'] ?? null);
    $start = dfrFeedEventTime($event['start'] ?? null);
    $end = dfrFeedEventTime($event['end'] ?? null);
    $status = $event['status'] ?? 'scheduled';
    if ($url === null || $start === null || $end === null || $end < $start
        || !in_array($status, ['scheduled', 'cancelled', 'postponed', 'rescheduled'], true)
        || !dfrShotgunPosterValid($event['image'] ?? null)) { return null; }

    $limits = ['title' => 2000, 'date' => 720, 'venue' => 2000, 'description' => 50000, 'lineup' => 8000];
    foreach ($limits as $field => $limit) {
        if (!isset($event[$field]) || !is_string($event[$field]) || strlen($event[$field]) > $limit) { return null; }
    }
    if (trim($event['title']) === '' || trim($event['date']) === '' || trim($event['venue']) === '') { return null; }
    $media = $event['media'] ?? [];
    if (!is_array($media) || count($media) > 32) { return null; }
    foreach ($media as $label => $href) {
        if (!is_string($label) || trim($label) === '' || strlen($label) > 500
            || !dfrFeedHttpsUrlValid($href, ['shotgun.live', 'www.instagram.com', 'instagram.com', 'www.youtube.com', 'youtube.com', 'youtu.be'])) { return null; }
    }

    $clean = [
        'organizer' => $organizer, 'project' => $event['project'], 'title' => $event['title'],
        'start' => $event['start'], 'end' => $event['end'], 'date' => dfrFeedEventDateLabel($start, $end), 'venue' => $event['venue'],
        'description' => $event['description'], 'lineup' => $event['lineup'], 'image' => $event['image'],
        'url' => $url, 'media' => $media, 'status' => $status,
    ];
    $clean['thumbnail'] = dfrShotgunPosterThumbnail($clean['image'], 640, 960);
    $clean['mobile_thumbnail'] = dfrShotgunPosterThumbnail($clean['image'], 360, 540);
    return $clean;
}

function dfrCleanEventsFeed(mixed $document): ?array
{
    if (!is_array($document) || ($document['schema_version'] ?? null) !== 1
        || dfrFeedEventTime($document['generated_at'] ?? null) === null
        || !is_array($document['events'] ?? null) || !array_is_list($document['events']) || count($document['events']) > 2000) {
        return null;
    }
    $events = [];
    foreach ($document['events'] as $event) {
        if (!is_array($event)) { return null; }
        $clean = dfrCleanFeedEvent($event);
        if ($clean === null) { return null; }
        if (isset($events[$clean['url']]) && $events[$clean['url']]['organizer'] !== $clean['organizer']) { return null; }
        $events[$clean['url']] = $clean;
    }
    return ['schema_version' => 1, 'generated_at' => $document['generated_at'], 'events' => array_values($events)];
}

function dfrReadEventsFeed(string $path): ?array
{
    if (!is_file($path) || !is_readable($path)) { return null; }
    $body = @file_get_contents($path, false, null, 0, 5 * 1024 * 1024 + 1);
    if ($body === false || strlen($body) > 5 * 1024 * 1024) { return null; }
    try {
        return dfrCleanEventsFeed(json_decode($body, true, 64, JSON_THROW_ON_ERROR));
    } catch (JsonException $error) { return null; }
}

function dfrEvents(?string $file = null): array
{
    $seed = require __DIR__ . '/events.php';
    $automatic = dfrReadEventsFeed($file ?? __DIR__ . '/../data/events.json');
    if ($automatic === null) { return $seed; }
    $events = [];
    foreach ($seed as $event) {
        $events[dfrShotgunEventUrl($event['url']) ?? $event['url']] = $event;
    }
    foreach ($automatic['events'] as $event) {
        $key = $event['url'];
        if (isset($events[$key])) {
            $editorial = $events[$key];
            if ($editorial['project'] !== $event['project']) { continue; }
            $updated = array_replace($event, $editorial);
            foreach (['thumbnail', 'mobile_thumbnail'] as $field) {
                if (!isset($editorial[$field])) { unset($updated[$field]); }
            }
            if (strtotime($editorial['start']) !== strtotime($event['start']) || strtotime($editorial['end']) !== strtotime($event['end'])) {
                foreach (['start', 'end', 'date'] as $field) { $updated[$field] = $event[$field]; }
            }
            foreach (['organizer', 'url', 'venue', 'status'] as $field) { $updated[$field] = $event[$field]; }
            $event = $updated;
        }
        $events[$key] = $event;
    }
    return array_values($events);
}
