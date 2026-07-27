<?php

declare(strict_types=1);

require dirname(__DIR__) . '/bootstrap.php';

use Professor\AnalysisJobRepository;
use Professor\ArtifactContract;
use Professor\Config;
use Professor\Database;
use Professor\GitHubRepository;
use Professor\LearnerProfile;
use Professor\ProgressRepository;
use Professor\ProjectArtifacts;
use Professor\ProjectRepository;
use Professor\ProjectSync;
use Professor\View;

session_start();

$database = new Database();
$pdo = $database->connection();
$projects = new ProjectRepository($pdo);
$jobs = new AnalysisJobRepository($pdo);
$progress = new ProgressRepository($pdo);
$learner = new LearnerProfile($pdo);

// Discover any agent-committed artifacts and index them. Cheap and idempotent.
(new ProjectSync($projects))->run();

$basePath = rtrim(str_replace('\\', '/', dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '/'))), '/');
$basePath = $basePath === '.' ? '' : $basePath;
$assetVersion = (string) (filemtime(__DIR__ . '/assets/app.css') ?: time());

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(24));
}
$csrf = (string) $_SESSION['csrf_token'];
$error = null;

function redirect(string $to): never
{
    header('Location: ' . $to);
    exit;
}

$view = new View($basePath, Config::get('APP_NAME', 'Project Professor') ?? 'Project Professor', $assetVersion, $csrf);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? 'add_repo');
    if (!hash_equals($csrf, (string) ($_POST['csrf_token'] ?? ''))) {
        $error = 'Your session expired. Refresh the page and try again.';
    } elseif ($action === 'add_repo') {
        try {
            $metadata = (new GitHubRepository())->fetch((string) ($_POST['repository_url'] ?? ''));
            $existing = $projects->findByUrl($metadata['github_url']);
            if ($existing !== null) {
                redirect($view->url(['project' => $existing['id']]));
            }
            // The hosted app only enqueues: it records the project in SQLite and
            // never writes into projects/. Seeding the durable workspace is the
            // agent's job (professor.php add) in a clone that can commit it, so
            // the deployed git tree is never dirtied by runtime file writes.
            $slug = ArtifactContract::slug($metadata['owner'], $metadata['repository']);
            $artifactPath = APP_ROOT . '/projects/' . $slug;
            $id = $projects->create($metadata, $artifactPath);
            $jobs->ensure($id, (string) $metadata['analyzed_commit']);
            redirect($view->url(['project' => $id, 'created' => 1]));
        } catch (Throwable $exception) {
            $error = $exception->getMessage();
        }
    } elseif ($action === 'complete_lesson') {
        $projectId = (int) ($_POST['project'] ?? 0);
        $project = $projects->find($projectId);
        if ($project !== null) {
            $artifacts = ProjectArtifacts::fromSlug((string) $project['slug']);
            $lessonId = (string) ($_POST['lesson'] ?? '');
            $moduleId = (string) ($_POST['module'] ?? '');
            $found = $artifacts->findLesson($lessonId);
            if ($found !== null) {
                $rating = isset($_POST['self_rating']) ? (int) $_POST['self_rating'] : null;
                $progress->complete($projectId, $moduleId, $lessonId, $rating);
                foreach ($found['lesson']['concepts'] ?? [] as $conceptId) {
                    $concept = $artifacts->concept((string) $conceptId);
                    $learner->record(
                        (string) $conceptId,
                        (string) ($concept['name'] ?? $conceptId),
                        (string) $project['slug'],
                        $rating
                    );
                }
            }
            redirect($view->url(['project' => $projectId, 'view' => 'lesson', 'lesson' => $lessonId, 'done' => 1]));
        }
        $error = 'That project could not be found.';
    }
}

// ---- GET routing ----------------------------------------------------------
$page = (string) ($_GET['view'] ?? 'home');
$projectId = isset($_GET['project']) ? (int) $_GET['project'] : 0;
$project = $projectId > 0 ? $projects->find($projectId) : null;

if ($project === null) {
    // Home / library.
    $library = [];
    foreach ($projects->all() as $row) {
        $artifacts = ProjectArtifacts::fromSlug((string) $row['slug']);
        $total = countLessons($artifacts);
        $row['understanding'] = $progress->understandingPercent((int) $row['id'], $total);
        $library[] = $row;
    }
    echo $view->page(
        $view->appName() . ' — Your software library',
        'home',
        ['library' => $library, 'error' => $error, 'submitted' => (string) ($_POST['repository_url'] ?? '')]
    );
    exit;
}

$artifacts = ProjectArtifacts::fromSlug((string) $project['slug']);
$totalLessons = countLessons($artifacts);
$understanding = $progress->understandingPercent($projectId, $totalLessons);
$completedLessons = $progress->forProject($projectId);
$job = $jobs->forProject($projectId);

$shared = [
    'project' => $project,
    'artifacts' => $artifacts,
    'understanding' => $understanding,
    'totalLessons' => $totalLessons,
    'completedLessons' => $completedLessons,
    'job' => $job,
    'active' => $page,
];

switch ($page) {
    case 'architecture':
        echo $view->page(title($project, 'Architecture'), 'architecture', $shared);
        break;
    case 'flows':
        $flowId = (string) ($_GET['flow'] ?? '');
        if ($flowId !== '' && $artifacts->flow($flowId) !== null) {
            echo $view->page(title($project, 'Flow'), 'flow', $shared + ['flow' => $artifacts->flow($flowId)]);
        } else {
            echo $view->page(title($project, 'Flows'), 'flows', $shared);
        }
        break;
    case 'concepts':
        echo $view->page(title($project, 'Concepts'), 'concepts', $shared + ['learnerConcepts' => $learner->all()]);
        break;
    case 'curriculum':
        echo $view->page(title($project, 'Curriculum'), 'curriculum', $shared);
        break;
    case 'lesson':
        $found = $artifacts->findLesson((string) ($_GET['lesson'] ?? ''));
        if ($found === null) {
            echo $view->page(title($project, 'Curriculum'), 'curriculum', $shared);
        } else {
            echo $view->page(
                title($project, (string) ($found['lesson']['title'] ?? 'Lesson')),
                'lesson',
                $shared + [
                    'module' => $found['module'],
                    'lesson' => $found['lesson'],
                    'lessonComplete' => $progress->isComplete($projectId, (string) $found['lesson']['id']),
                    'exercises' => $artifacts->exercises($found['module']),
                    'justCompleted' => isset($_GET['done']),
                ]
            );
        }
        break;
    case 'provenance':
        echo $view->page(title($project, 'Provenance'), 'provenance', $shared);
        break;
    case 'overview':
    default:
        echo $view->page(title($project, 'Overview'), 'overview', $shared + ['created' => isset($_GET['created'])]);
        break;
}

function countLessons(ProjectArtifacts $artifacts): int
{
    $total = 0;
    foreach ($artifacts->modules() as $module) {
        $total += count($module['lessons'] ?? []);
    }
    return $total;
}

function title(array $project, string $section): string
{
    return $project['owner'] . '/' . $project['repository'] . ' — ' . $section;
}
