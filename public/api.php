<?php

declare(strict_types=1);

/**
 * Read-only JSON API for the analysis queue.
 *
 * Endpoints (GET only):
 *   /api.php                          → the analysis queue (default)
 *   /api.php?resource=queue           → the analysis queue
 *   /api.php?resource=projects        → every project + status
 *   /api.php?resource=brief&slug=SLUG → machine-readable analysis brief
 *
 * A cloud coding agent queries the deployed site to discover which repositories
 * need analysis, then analyzes each and commits the artifacts back for deploy.
 */

require dirname(__DIR__) . '/bootstrap.php';

use Professor\AnalysisJobRepository;
use Professor\Api;
use Professor\Database;
use Professor\ProjectRepository;
use Professor\ProjectSync;

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-cache, must-revalidate');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

function send(array $payload, int $status = 200): never
{
    http_response_code($status);
    echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    send(['error' => 'This API is read-only. Use GET.'], 405);
}

try {
    $database = new Database();
    $projects = new ProjectRepository($database->connection());
    $jobs = new AnalysisJobRepository($database->connection());

    // Keep the index aligned with committed artifacts before reporting the queue.
    (new ProjectSync($projects))->run();

    $api = new Api($projects, $jobs);
    $resource = (string) ($_GET['resource'] ?? 'queue');

    switch ($resource) {
        case 'projects':
            send($api->projects());
        case 'brief':
            $slug = (string) ($_GET['slug'] ?? '');
            $brief = $slug === '' ? null : $api->brief($slug);
            if ($brief === null) {
                send(['error' => 'Unknown project slug.', 'slug' => $slug], 404);
            }
            send($brief);
        case 'queue':
            send($api->queue());
        default:
            send(['error' => 'Unknown resource.', 'available' => ['queue', 'projects', 'brief']], 400);
    }
} catch (Throwable $exception) {
    send(['error' => 'The API is temporarily unavailable.'], 500);
}
