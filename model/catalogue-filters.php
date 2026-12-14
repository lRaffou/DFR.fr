<?php
declare(strict_types=1);
require_once __DIR__ . '/release-catalogue.php';

function dfrCatalogueArtists(array $profiles): array
{
    $artists = [];
    foreach ($profiles as $id => $profile) {
        $slug = $profile['slug'] ?? $id;
        $spotifyUrl = $profile['social_spotify'] ?? '';
        $artists[$slug] = [
            'name' => $profile['name'],
            'spotify_id' => preg_match('~^https://open\.spotify\.com/artist/([A-Za-z0-9]{22})$~D', $spotifyUrl, $match) === 1
                ? $match[1]
                : null,
        ];
    }
    return $artists;
}

function dfrCatalogueMatchesArtist(array $release, array $artist): bool
{
    if ($artist['spotify_id'] !== null && in_array($artist['spotify_id'], $release['artist_ids'], true)) {
        return true;
    }
    $name = preg_quote($artist['name'], '~');
    foreach (explode(',', $release['artist']) as $credit) {
        if (preg_match('~\A' . $name . '\z~iu', trim($credit)) === 1) { return true; }
    }
    return false;
}

function dfrCatalogueIsCollaboration(array $release, array $frenzysax): bool
{
    // Keep the same interpretation as the collaboration slot in À la une.
    return count(array_unique($release['artist_ids'])) > 1
        || str_contains($release['artist'], ',')
        || dfrCatalogueMatchesArtist($release, $frenzysax);
}

function dfrCatalogueSelection(array $releases, array $profiles, array $query): array
{
    $artists = dfrCatalogueArtists($profiles);
    $artist = $query['artiste'] ?? '';
    $artist = is_string($artist) && isset($artists[$artist]) ? $artist : '';
    $collaborations = ($query['collaborations'] ?? null) === '1';
    $filters = [];
    if ($artist !== '') { $filters['artiste'] = $artist; }
    if ($collaborations) { $filters['collaborations'] = '1'; }

    $catalogue = array_merge($releases['featured'], $releases['catalog']);
    if ($filters) {
        $selectedArtist = $artists[$artist] ?? null;
        $catalogue = array_values(array_filter(
            $catalogue,
            static fn(array $release): bool =>
                ($selectedArtist === null || dfrCatalogueMatchesArtist($release, $selectedArtist))
                && (!$collaborations || dfrCatalogueIsCollaboration($release, $artists['frenzysax']))
        ));
    }
    usort($catalogue, static fn(array $a, array $b): int => strcmp($b['date'], $a['date']) ?: strcmp($a['id'], $b['id']));

    return [
        'artists' => $artists,
        'artist' => $artist,
        'filters' => $filters,
        'count' => count($catalogue),
        'pagination' => dfrCataloguePage($catalogue, $query['page'] ?? 1),
    ];
}
