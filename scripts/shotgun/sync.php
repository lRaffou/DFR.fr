<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/lib.php';

try {
    $output = __DIR__ . '/../../data/events.json';
    $dryRun = false;
    $outputProvided = false;
    foreach (array_slice($argv, 1) as $argument) {
        if ($argument === '--dry-run' && !$dryRun) { $dryRun = true; continue; }
        if (str_starts_with($argument, '--output=') && !$outputProvided) {
            $output = substr($argument, strlen('--output='));
            $outputProvided = true;
            continue;
        }
        throw new InvalidArgumentException('Utiliser php scripts/shotgun/sync.php [--output=data/events.json] [--dry-run].');
    }
    $reader = null;
    $report = shotgunSyncFile($output, static function (string $url) use (&$reader, $dryRun): string {
        $reader ??= shotgunReader($dryRun);
        return $reader($url);
    }, $dryRun);
    $report['source_mode'] = getenv('JINA_API_KEY') ? 'browser_fresh' : 'anonymous_cache';
    echo json_encode($report, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . "\n";
} catch (InvalidArgumentException $error) {
    fwrite(STDERR, $error->getMessage() . "\n");
    exit(2);
} catch (Throwable $error) {
    fwrite(STDERR, gmdate(DATE_ATOM) . ' ERREUR : ' . $error->getMessage() . "\n");
    exit(1);
}
