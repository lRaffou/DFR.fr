<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/status.php';

$checks = 0;
function checkStatus(bool $condition, string $message): void
{
    global $checks;
    if (!$condition) { throw new RuntimeException($message); }
    $checks++;
}

$directory = sys_get_temp_dir() . '/dfr-status-test-' . bin2hex(random_bytes(6));
if (!mkdir($directory, 0700)) { throw new RuntimeException('Dossier de test indisponible.'); }
$cataloguePath = $directory . '/releases.json';
$successPath = $directory . '/last-success.json';
$now = new DateTimeImmutable('2026-12-14T09:00:00Z');
$release = [
    'title' => 'Titre de test', 'artist' => 'Artiste de test', 'date' => '2026-11-01',
    'artist_ids' => [str_repeat('A', 22)], 'image' => '/img/test.webp',
    'spotify' => 'https://open.spotify.com/album/' . str_repeat('B', 22),
];
$catalogue = ['schema_version' => 1, 'generated_at' => '2026-12-13T18:00:08Z', 'releases' => [$release]];
$success = ['mode' => 'apply', 'playlist_id' => DFR_SPOTIFY_PLAYLIST, 'at' => '2026-12-13T18:00:08Z'];
try {
    file_put_contents($cataloguePath, json_encode($catalogue));
    file_put_contents($successPath, json_encode($success));
    $report = dfrSyncStatus($cataloguePath, $directory, $now);
    checkStatus($report['status'] === 'ok' && $report['checks']['catalogue']['releases'] === 1, 'Le catalogue et le succès récents sont reconnus.');

    $report = dfrSyncStatus($cataloguePath, null, $now);
    checkStatus($report['status'] === 'ok' && $report['checks']['spotify']['status'] === 'not_checked', 'L’état privé absent de la configuration est explicitement non contrôlé.');

    $old = new DateTimeImmutable('2026-12-15T07:00:00Z');
    $report = dfrSyncStatus($cataloguePath, $directory, $old);
    checkStatus($report['status'] === 'warning' && $report['checks']['catalogue']['reason'] === 'stale'
        && $report['checks']['spotify']['reason'] === 'stale', 'Un retard de plus de 36 heures est signalé pour les deux données.');
    file_put_contents($successPath, json_encode(array_replace($success, ['at' => '2026-12-11T18:00:00Z'])));
    $report = dfrSyncStatus($cataloguePath, $directory, $now);
    checkStatus($report['status'] === 'warning' && $report['checks']['catalogue']['status'] === 'ok'
        && $report['checks']['spotify']['reason'] === 'stale', 'Un catalogue récent ne masque pas un retard de synchronisation Spotify.');
    file_put_contents($successPath, json_encode($success));
    file_put_contents($cataloguePath, json_encode(array_replace($catalogue, ['generated_at' => '2026-12-11T18:00:00Z'])));
    $report = dfrSyncStatus($cataloguePath, $directory, $now);
    checkStatus($report['status'] === 'warning' && $report['checks']['spotify']['status'] === 'ok'
        && $report['checks']['catalogue']['reason'] === 'stale', 'Un succès Spotify récent ne masque pas un retard du catalogue.');
    file_put_contents($cataloguePath, json_encode($catalogue));
    checkStatus(dfrStatusFreshness('2026-12-12T21:00:00Z', $now, 36)['status'] === 'ok', 'Le seuil exact de 36 heures reste accepté.');
    checkStatus(dfrStatusFreshness('2026-12-13T19:00:08+01:00', $now, 36) === dfrStatusFreshness('2026-12-13T18:00:08Z', $now, 36), 'Les fuseaux différents du même instant produisent le même résultat.');
    checkStatus(dfrStatusFreshness('2026-12-14T09:10:00Z', $now, 36)['reason'] === 'timestamp_in_future', 'Une date future au-delà de cinq minutes est refusée.');
    foreach ([null, ['unexpected'], 'hier', '2026-02-31T12:00:00Z'] as $timestamp) {
        checkStatus(dfrStatusFreshness($timestamp, $now, 36)['reason'] === 'invalid_timestamp', 'Une date absente ou invalide est signalée.');
    }

    $report = dfrSyncStatus($cataloguePath, $directory . '/missing', $now);
    checkStatus($report['status'] === 'error' && $report['checks']['spotify']['reason'] === 'last_success_missing_or_unreadable', 'Un dernier succès privé manquant ne passe pas silencieusement.');
    file_put_contents($successPath, '{invalid');
    checkStatus(dfrSyncStatus($cataloguePath, $directory, $now)['checks']['spotify']['reason'] === 'invalid_last_success', 'Un journal de succès corrompu est signalé.');
    file_put_contents($successPath, json_encode(array_replace($success, ['mode' => 'dry-run'])));
    checkStatus(dfrSyncStatus($cataloguePath, $directory, $now)['checks']['spotify']['reason'] === 'invalid_last_success', 'Une simulation ne vaut pas dernier succès de publication.');
    file_put_contents($successPath, json_encode(array_replace($success, ['playlist_id' => 'autre-playlist'])));
    checkStatus(dfrSyncStatus($cataloguePath, $directory, $now)['checks']['spotify']['reason'] === 'invalid_last_success', 'Le succès d’une autre playlist est refusé.');

    file_put_contents($cataloguePath, json_encode(array_replace($catalogue, ['releases' => []])));
    checkStatus(dfrSyncStatus($cataloguePath, null, $now)['checks']['catalogue']['reason'] === 'catalogue_empty', 'Un catalogue automatique vide est signalé.');
    file_put_contents($cataloguePath, '{invalid');
    checkStatus(dfrSyncStatus($cataloguePath, null, $now)['checks']['catalogue']['reason'] === 'invalid_catalogue', 'Un catalogue corrompu est signalé.');
    checkStatus(dfrSyncStatus($directory . '/missing.json', null, $now)['checks']['catalogue']['reason'] === 'catalogue_missing', 'Un catalogue manquant est signalé.');
    echo "$checks contrôles de surveillance réussis.\n";
} finally {
    foreach ([$cataloguePath, $successPath] as $path) { if (is_file($path)) { unlink($path); } }
    rmdir($directory);
}
