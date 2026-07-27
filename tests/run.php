<?php

declare(strict_types=1);

require dirname(__DIR__) . '/bootstrap.php';

use Professor\AnalysisJobRepository;
use Professor\Api;
use Professor\ArtifactBuilder;
use Professor\ArtifactValidator;
use Professor\Database;
use Professor\GitHubRepository;
use Professor\LearnerProfile;
use Professor\Markdown;
use Professor\ProgressRepository;
use Professor\ProjectArtifacts;
use Professor\ProjectRepository;
use Professor\ProjectSync;
use Professor\View;

$passed = 0;

function check(bool $condition, string $message): void
{
    global $passed;
    if (!$condition) {
        throw new RuntimeException('FAIL: ' . $message);
    }
    $passed++;
    echo "PASS: {$message}\n";
}

function writeJson(string $path, array $value): void
{
    @mkdir(dirname($path), 0775, true);
    file_put_contents($path, json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n");
}

// ---- GitHub URL handling (V1) ---------------------------------------------
$parsed = GitHubRepository::parseUrl('https://github.com/openai/openai-php.git');
check($parsed === ['owner' => 'openai', 'repository' => 'openai-php'], 'GitHub URLs are normalized');

try {
    GitHubRepository::parseUrl('https://example.com/not-github');
    check(false, 'Invalid hosts are rejected');
} catch (InvalidArgumentException) {
    check(true, 'Invalid hosts are rejected');
}

// ---- Workspace, persistence, and the new state tables ----------------------
$temp = sys_get_temp_dir() . '/project-professor-' . bin2hex(random_bytes(5));
mkdir($temp . '/projects', 0775, true);
$database = new Database($temp . '/test.sqlite');
$pdo = $database->connection();
$repository = new ProjectRepository($pdo);
$jobs = new AnalysisJobRepository($pdo);
$learner = new LearnerProfile($pdo);
$progress = new ProgressRepository($pdo);

$metadata = [
    'owner' => 'example',
    'repository' => 'learning-repo',
    'github_url' => 'https://github.com/example/learning-repo',
    'description' => 'A test repository',
    'default_branch' => 'main',
    'analyzed_commit' => str_repeat('a', 40),
    'primary_language' => 'PHP',
    'languages' => ['PHP', 'CSS'],
    'frameworks' => [],
    'license_name' => 'MIT License',
    'repository_size_kb' => 120,
    'stars' => 2,
];
$artifact = (new ArtifactBuilder($temp . '/projects'))->create($metadata);
$id = $repository->create($metadata, $artifact);
$project = $repository->find($id);

check($project !== null && $project['repository'] === 'learning-repo', 'Project metadata persists in SQLite');
check($project['status'] === 'needs_analysis', 'A new project starts as needs_analysis');
check(is_file($artifact . '/project.json'), 'Project manifest is created');
check(is_file($artifact . '/analysis/provenance.json'), 'Provenance artifact is created');
check(is_file($artifact . '/analysis/flows.json'), 'Analysis contract is created');
check(is_file($artifact . '/knowledge/concepts.json'), 'Knowledge contract is created');
check(is_file($artifact . '/curriculum/curriculum.json'), 'Curriculum contract is created');
check(is_file($artifact . '/progress/learner.json'), 'Learner progress contract is created');

$manifest = json_decode((string) file_get_contents($artifact . '/project.json'), true);
check(($manifest['provenance']['commit_analyzed'] ?? '') === str_repeat('a', 40), 'Manifest records the analyzed commit');
check(($manifest['provenance']['updates_automatically'] ?? true) === false, 'Manifest never claims to auto-update');
check(str_contains((string) ($manifest['provenance']['freshness_note'] ?? ''), 'may have changed'), 'Manifest carries a freshness warning');

// Analysis job state machine.
$jobs->ensure($id, $metadata['analyzed_commit']);
$jobs->advance($id, 'inventory');
$job = $jobs->forProject($id);
check($job !== null && $job['status'] === 'inventory' && $job['last_successful_stage'] === 'inventory', 'Analysis job state advances and is resumable');

// Cross-project learner model.
$learner->record('queues', 'Queues', 'example-learning-repo', 3);
$learner->record('queues', 'Queues', 'other-project', 5);
$concept = $learner->get('queues');
check($concept !== null && (int) $concept['confidence'] === 5, 'Learner confidence keeps the best evidence');
check(count($concept['encounters']) === 2, 'Learner concept remembers cross-project encounters');

// Lesson progress + derived understanding.
$progress->complete($id, 'module-01', 'lesson-01', 4);
check($progress->isComplete($id, 'lesson-01'), 'Lesson completion is recorded');
check($progress->understandingPercent($id, 4) === 25, 'Understanding percent derives from completed lessons');

// ---- Validator: a freshly seeded (unanalyzed) project is structurally OK ----
$seedResult = (new ArtifactValidator($artifact))->validate();
check($seedResult['ok'] === true, 'A seeded project passes structural validation');

// ---- Validator: broken references are caught -------------------------------
$broken = (new ArtifactBuilder($temp . '/projects'))->create([
    'owner' => 'x', 'repository' => 'broken', 'github_url' => 'https://github.com/x/broken',
    'description' => null, 'default_branch' => 'main', 'analyzed_commit' => str_repeat('b', 40),
    'primary_language' => 'PHP', 'languages' => ['PHP'], 'frameworks' => [], 'license_name' => null,
    'repository_size_kb' => 1, 'stars' => 0,
]);
// Introduce deliberate structural defects.
writeJson($broken . '/knowledge/concepts.json', [
    ['id' => 'dup', 'name' => 'A', 'evidence' => ['f.php']],
    ['id' => 'dup', 'name' => 'B', 'evidence' => ['g.php']],       // duplicate id
    ['id' => 'no-evidence', 'name' => 'C', 'evidence' => []],       // missing evidence
]);
writeJson($broken . '/knowledge/graph.json', [
    'nodes' => [['id' => 'n1', 'label' => 'N1', 'kind' => 'concept']],
    'edges' => [['source' => 'n1', 'target' => 'ghost', 'relationship' => 'x', 'explanation' => 'y']], // dangling edge
]);
writeJson($broken . '/knowledge/prerequisites.json', [
    'nodes' => ['dup'],
    'edges' => [['from' => 'dup', 'to' => 'missing-concept', 'reason' => 'r']], // unknown concept
]);
writeJson($broken . '/curriculum/curriculum.json', [
    'title' => 'x', 'summary' => 'y', 'modules' => [
        ['id' => 'm1', 'order' => 1, 'title' => 'M', 'lessons' => [
            ['id' => 'l1', 'title' => 'L', 'file' => 'm1/does-not-exist.md', 'concepts' => ['unknown-x']],
        ], 'exercises' => 'm1/missing-exercises.json'],
    ],
]);
$brokenResult = (new ArtifactValidator($broken))->validate();
$blob = implode("\n", $brokenResult['errors']);
check($brokenResult['ok'] === false, 'Broken project fails validation');
check(str_contains($blob, "Duplicate concept id 'dup'"), 'Validator catches duplicate ids');
check(str_contains($blob, "Concept 'no-evidence' has no repository evidence"), 'Validator catches missing evidence');
check(str_contains($blob, "unknown node 'ghost'"), 'Validator catches dangling graph edges');
check(str_contains($blob, "unknown concept 'missing-concept'"), 'Validator catches bad prerequisite references');
check(str_contains($blob, 'Lesson file missing'), 'Validator catches missing lesson files');
check(str_contains($blob, "references unknown concept 'unknown-x'"), 'Validator catches lessons referencing unknown concepts');

// A project cannot be "complete" while it is empty.
$manifestPath = $seedResult === null ? '' : $artifact . '/project.json';
$m = json_decode((string) file_get_contents($manifestPath), true);
$m['pipeline']['status'] = 'complete';
file_put_contents($manifestPath, json_encode($m, JSON_PRETTY_PRINT));
$completeResult = (new ArtifactValidator($artifact))->validate();
check($completeResult['ok'] === false, 'An empty project cannot be marked complete');

// ---- ProjectSync imports committed artifacts -------------------------------
$syncDb = new Database($temp . '/sync.sqlite');
$syncRepo = new ProjectRepository($syncDb->connection());
$syncResult = (new ProjectSync($syncRepo, $temp . '/projects'))->run();
check($syncResult['imported'] >= 1, 'ProjectSync imports committed artifacts into a fresh index');
check($syncRepo->findBySlug('example-learning-repo') !== null, 'Synced project is discoverable by slug');

// ---- Queue API -------------------------------------------------------------
$api = new Api($repository, $jobs, $temp . '/projects');
$queue = $api->queue();
check($queue['resource'] === 'queue' && $queue['count'] >= 1, 'API queue lists pending projects');
$slugs = array_column($queue['queue'], 'slug');
check(in_array('example-learning-repo', $slugs, true), 'API queue includes the seeded needs_analysis project');
$item = $queue['queue'][array_search('example-learning-repo', $slugs, true)];
check($item['github_url'] === 'https://github.com/example/learning-repo' && $item['resume_from'] === 'inventory', 'API queue item carries repo URL and resume stage');
check(isset($item['commands'][0]) && str_contains($item['commands'][0], 'add '), 'API queue item includes ready-to-run commands');
$brief = $api->brief('example-learning-repo');
check($brief !== null && $brief['target']['commit'] === str_repeat('a', 40), 'API brief returns the analysis target');
check($api->brief('does-not-exist') === null, 'API brief returns null for unknown slug');

// ---- Markdown + View smoke -------------------------------------------------
$html = Markdown::render("# Title\n\nA **bold** and `code` line.\n\n- one\n- two\n");
check(str_contains($html, '<h1>Title</h1>') && str_contains($html, '<strong>bold</strong>') && str_contains($html, '<li>one</li>'), 'Markdown renders headings, emphasis, and lists');
check(!str_contains(Markdown::render('<script>alert(1)</script>'), '<script>'), 'Markdown escapes raw HTML');

$view = new View('', 'Project Professor', '1', 'tok');
$home = $view->page('t', 'home', ['library' => [], 'error' => null, 'submitted' => '']);
check(str_contains($home, 'Projects library'), 'The home template renders');

// ---- The committed VibeKB proof project validates --------------------------
$vibekb = dirname(__DIR__) . '/projects/cubixmeow-commits-vibekb';
if (is_dir($vibekb)) {
    $proof = (new ArtifactValidator($vibekb))->validate();
    check($proof['ok'] === true, 'The committed VibeKB proof project passes validation');
    $artifacts = new ProjectArtifacts($vibekb);
    check(count($artifacts->flows()) >= 5, 'VibeKB project has at least five flows');
    check(count($artifacts->concepts()) >= 10, 'VibeKB project has at least ten concepts');
    check($artifacts->status() === 'complete', 'VibeKB project is marked complete');
}

echo "\n{$passed} checks passed.\n";
