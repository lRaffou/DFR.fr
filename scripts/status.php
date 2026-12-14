<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__ . '/../model/release-catalogue.php';
require_once __DIR__ . '/../model/site.php';

function dfrStatusFreshness(mixed $value, DateTimeImmutable $now, int $maxAgeHours): array
{
    if (!is_string($value) || !preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:Z|[+-]\d{2}:\d{2})$/D', $value)) {
        return ['status' => 'error', 'reason' => 'invalid_timestamp'];
    }
    try {
        $updated = new DateTimeImmutable($value);
        $errors = DateTimeImmutable::getLastErrors();
        if ($errors !== false && ($errors['warning_count'] || $errors['error_count'])) {
            return ['status' => 'error', 'reason' => 'invalid_timestamp'];
        }
    } catch (Exception $error) {
        return ['status' => 'error', 'reason' => 'invalid_timestamp'];
    }
    $age = $now->getTimestamp() - $updated->getTimestamp();
    if ($age < -300) {
        return ['status' => 'error', 'reason' => 'timestamp_in_future'];
    }
    $stale = $age > $maxAgeHours * 3600;
    return [
        'status' => $stale ? 'warning' : 'ok',
        'reason' => $stale ? 'stale' : 'fresh',
        'updated_at' => $updated->setTimezone(new DateTimeZone('UTC'))->format(DATE_ATOM),
        'age_hours' => round(max(0, $age) / 3600, 2),
        'max_age_hours' => $maxAgeHours,
    ];
}

function dfrSyncStatus(string $cataloguePath, ?string $stateDirectory = null, ?DateTimeImmutable $now = null, int $maxAgeHours = 36): array
{
    $now ??= new DateTimeImmutable('now', new DateTimeZone('UTC'));
    $catalogue = dfrReadCatalogue($cataloguePath);
    $checks = [
        'catalogue' => ['status' => 'error', 'reason' => is_file($cataloguePath) ? 'invalid_catalogue' : 'catalogue_missing'],
        'spotify' => ['status' => 'not_checked', 'reason' => 'private_state_not_configured'],
    ];
    if ($catalogue !== null) {
        $checks['catalogue'] = $catalogue['releases'] === []
            ? ['status' => 'error', 'reason' => 'catalogue_empty']
            : dfrStatusFreshness($catalogue['generated_at'], $now, $maxAgeHours) + ['releases' => count($catalogue['releases'])];
    }
    if ($stateDirectory !== null) {
        $checks['spotify'] = ['status' => 'error', 'reason' => 'last_success_missing_or_unreadable'];
        $successPath = rtrim($stateDirectory, '/\\') . '/last-success.json';
        if (is_file($successPath) && is_readable($successPath) && filesize($successPath) <= 5 * 1024 * 1024) {
            try {
                $success = json_decode((string) file_get_contents($successPath), true, 512, JSON_THROW_ON_ERROR);
                $checks['spotify'] = is_array($success) && ($success['mode'] ?? null) === 'apply'
                    && ($success['playlist_id'] ?? null) === DFR_SPOTIFY_PLAYLIST
                    ? dfrStatusFreshness($success['at'] ?? null, $now, $maxAgeHours)
                    : ['status' => 'error', 'reason' => 'invalid_last_success'];
            } catch (JsonException $error) {
                $checks['spotify'] = ['status' => 'error', 'reason' => 'invalid_last_success'];
            }
        }
    }
    $statuses = array_column($checks, 'status');
    $status = in_array('error', $statuses, true) ? 'error' : (in_array('warning', $statuses, true) ? 'warning' : 'ok');
    return ['status' => $status, 'checked_at' => $now->format(DATE_ATOM), 'checks' => $checks];
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') !== realpath(__FILE__)) { return; }

if (array_slice($argv, 1) === ['--help']) {
    echo "Surveillance DFR du catalogue et du dernier succès Spotify.\n"
        . "php scripts/status.php [--catalogue-file=CHEMIN] [--state-dir=DOSSIER_PRIVE] [--max-age-hours=36]\n"
        . "Codes de sortie : 0 = contrôles OK, 1 = retard ou erreur, 2 = options invalides.\n"
        . "Sans dossier privé configuré, le contrôle Spotify est indiqué non contrôlé.\n";
    exit(0);
}

try {
    $options = [];
    foreach (array_slice($argv, 1) as $argument) {
        if (!preg_match('/^--(catalogue-file|state-dir|max-age-hours)=(.+)$/D', $argument, $match) || isset($options[$match[1]])) {
            throw new InvalidArgumentException('Utiliser php scripts/status.php [--catalogue-file=CHEMIN] [--state-dir=DOSSIER_PRIVE] [--max-age-hours=36].');
        }
        $options[$match[1]] = $match[2];
    }
    $maxAgeHours = filter_var($options['max-age-hours'] ?? 36, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 168]]);
    if ($maxAgeHours === false) { throw new InvalidArgumentException('Le délai de contrôle doit être compris entre 1 et 168 heures.'); }
    $stateDirectory = $options['state-dir'] ?? (getenv('DFR_SPOTIFY_STATE_DIR') ?: null);
    if ($stateDirectory === null && basename(dirname(__DIR__)) === 'public_html') {
        $stateDirectory = dirname(__DIR__, 2) . '/.dfr-spotify';
    }
    if ($stateDirectory !== null && !preg_match('~^(?:[A-Za-z]:[\\\\/]|/)~', $stateDirectory)) {
        throw new InvalidArgumentException('Le dossier privé doit être un chemin absolu.');
    }
    $report = dfrSyncStatus($options['catalogue-file'] ?? __DIR__ . '/../data/releases.json', $stateDirectory, maxAgeHours: $maxAgeHours);
    echo json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . "\n";
    exit($report['status'] === 'ok' ? 0 : 1);
} catch (InvalidArgumentException $error) {
    fwrite(STDERR, $error->getMessage() . "\n");
    exit(2);
}
