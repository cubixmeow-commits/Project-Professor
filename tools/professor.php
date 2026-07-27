<?php

declare(strict_types=1);

/**
 * Project Professor command-line workflow.
 *
 * This is the agent-facing entry point. A coding agent (Claude Code, Cursor,
 * etc.) runs it locally to discover which repository to analyze, where the
 * source and artifacts belong, which stages remain, and to validate generated
 * knowledge. The hosted PHP application never runs this — it only displays the
 * artifacts the agent commits.
 *
 * Usage:
 *   php tools/professor.php list
 *   php tools/professor.php status  <slug>
 *   php tools/professor.php analyze <slug>     # print the analysis brief
 *   php tools/professor.php validate [<slug>]  # validate one or all projects
 *   php tools/professor.php sync               # index committed artifacts
 */

require dirname(__DIR__) . '/bootstrap.php';

use Professor\AnalysisJobRepository;
use Professor\ArtifactBuilder;
use Professor\ArtifactContract;
use Professor\ArtifactValidator;
use Professor\Database;
use Professor\GitHubRepository;
use Professor\ProjectArtifacts;
use Professor\ProjectRepository;
use Professor\ProjectSync;

$command = $argv[1] ?? 'help';
$slug = $argv[2] ?? null;

$database = new Database();
$pdo = $database->connection();
$projects = new ProjectRepository($pdo);
$jobs = new AnalysisJobRepository($pdo);

// Keep the SQLite index aligned with the artifacts on disk before anything else.
(new ProjectSync($projects))->run();

function line(string $text = ''): void
{
    echo $text . "\n";
}

$projectsRoot = APP_ROOT . '/projects';

switch ($command) {
    case 'list':
        $rows = $projects->all();
        if ($rows === []) {
            line('No projects yet. Add a repository through the web app first.');
            break;
        }
        line(sprintf('%-40s %-16s %s', 'SLUG', 'STATUS', 'COMMIT'));
        foreach ($rows as $row) {
            line(sprintf('%-40s %-16s %s', $row['slug'], $row['status'], substr((string) $row['analyzed_commit'], 0, 12)));
        }
        break;

    case 'add':
        // Create a project workspace from a GitHub URL. This is how a cloud
        // agent turns a queue item (discovered via the JSON API) into a local
        // workspace it can fill and commit. Idempotent: an existing project is
        // reported, not duplicated. $slug here is actually the GitHub URL.
        $url = $slug;
        if ($url === null) {
            fwrite(STDERR, "Usage: php tools/professor.php add <github_url>\n");
            exit(2);
        }
        $metadata = (new GitHubRepository())->fetch($url);
        $existing = $projects->findByUrl($metadata['github_url']);
        if ($existing !== null) {
            $jobs->ensure((int) $existing['id'], (string) $existing['analyzed_commit']);
            line('Already present: ' . $existing['slug'] . ' (status: ' . $existing['status'] . ')');
            line('Next: php tools/professor.php analyze ' . $existing['slug']);
            break;
        }
        $artifactPath = (new ArtifactBuilder())->create($metadata);
        $id = $projects->create($metadata, $artifactPath);
        $jobs->ensure($id, (string) $metadata['analyzed_commit']);
        $newSlug = ArtifactContract::slug($metadata['owner'], $metadata['repository']);
        line('Added: ' . $newSlug . ' at commit ' . substr((string) $metadata['analyzed_commit'], 0, 12));
        line('Next: php tools/professor.php analyze ' . $newSlug);
        break;

    case 'status':
        $project = requireProject($projects, $slug);
        $artifacts = ProjectArtifacts::fromSlug((string) $project['slug']);
        $job = $jobs->forProject((int) $project['id']);
        $pipeline = $artifacts->pipeline();
        line('Project: ' . $project['slug']);
        line('Repository: ' . ($artifacts->repository()['url'] ?? $project['github_url']));
        line('Pipeline status: ' . ($pipeline['status'] ?? 'unknown'));
        line('Stages:');
        foreach ($pipeline['stages'] ?? [] as $stage => $state) {
            line(sprintf('  %-18s %s', $stage, $state));
        }
        if ($job !== null) {
            line('Job status: ' . $job['status'] . ' (last successful: ' . ($job['last_successful_stage'] ?? '—') . ')');
            if (!empty($job['error'])) {
                line('Job error: ' . $job['error']);
            }
        }
        break;

    case 'analyze':
        $project = requireProject($projects, $slug);
        $artifacts = ProjectArtifacts::fromSlug((string) $project['slug']);
        $repo = $artifacts->repository();
        $job = $jobs->ensure((int) $project['id'], (string) $project['analyzed_commit']);
        $workDir = APP_ROOT . '/.work/' . $project['slug'] . '/source';
        $artifactDir = 'projects/' . $project['slug'];
        $resume = $job['last_successful_stage'] ?? null;

        line('# Project Professor — analysis brief');
        line('');
        line('Read the durable instructions first: prompts/ANALYZE_REPOSITORY.md');
        line('');
        line('## Target');
        line('- Repository:   ' . ($repo['url'] ?? $project['github_url']));
        line('- Owner/Name:   ' . $project['owner'] . '/' . $project['repository']);
        line('- Branch:       ' . ($repo['branch_analyzed'] ?? $project['default_branch']));
        line('- Commit:       ' . ($repo['commit_analyzed'] ?? $project['analyzed_commit']));
        line('');
        line('## Where things go');
        line('- Clone source (read-only) into: ' . $workDir);
        line('  (git clone --depth 1 --branch <branch> <url> "' . $workDir . '"; then checkout the exact commit.)');
        line('  This path is under .work/ which is git-ignored. NEVER modify the cloned source.');
        line('- Write ALL artifacts under: ' . $artifactDir . '/');
        line('- Update the manifest:        ' . $artifactDir . '/project.json');
        line('');
        line('## Stages to run (resume from the last successful one)');
        line('- Last successful stage: ' . ($resume ?? 'none — start from the beginning'));
        foreach (ArtifactContract::STAGES as $stage) {
            $state = $artifacts->pipeline()['stages'][$stage] ?? 'pending';
            line(sprintf('  [%s] %s', $state === 'complete' ? 'x' : ' ', $stage));
        }
        line('');
        line('## Validation gates (must pass before status = complete)');
        line('- Run: php tools/professor.php validate ' . $project['slug']);
        line('- All required artifacts exist and parse; IDs unique; graph/prereq/flow/');
        line('  curriculum references resolve; every concept has evidence; provenance');
        line('  records the analyzed commit. Fix every ERROR before marking complete.');
        line('');
        line('## Remember');
        line('- The external repository is the textbook and is READ-ONLY.');
        line('- Ground every repository-specific claim in real source evidence.');
        line('- Mark honest verification states (verified/supported/inferred/unknown).');
        line('- Set pipeline.status to "complete" only when validation passes.');

        // Move the job out of "queued" so status reflects that work has begun.
        if (($job['status'] ?? 'queued') === 'queued') {
            $jobs->advance((int) $project['id'], 'ingesting');
        }
        break;

    case 'validate':
        $targets = [];
        if ($slug !== null) {
            $project = requireProject($projects, $slug);
            $targets[] = ProjectArtifacts::fromSlug((string) $project['slug'])->base();
        } else {
            foreach (glob($projectsRoot . '/*/project.json') ?: [] as $manifest) {
                $targets[] = dirname($manifest);
            }
        }
        if ($targets === []) {
            line('No projects to validate.');
            break;
        }
        $failed = 0;
        foreach ($targets as $base) {
            $result = (new ArtifactValidator($base))->validate();
            line('Validating: ' . basename($base));
            foreach ($result['errors'] as $e) {
                line('  ERROR  ' . $e);
            }
            foreach ($result['warnings'] as $w) {
                line('  warn   ' . $w);
            }
            line('  ' . count($result['errors']) . ' error(s), ' . count($result['warnings']) . ' warning(s) — ' . ($result['ok'] ? 'OK' : 'FAILED'));
            if (!$result['ok']) {
                $failed++;
            }
        }
        if ($failed > 0) {
            line('');
            line($failed . ' project(s) failed validation.');
            exit(1);
        }
        break;

    case 'sync':
        $result = (new ProjectSync($projects))->run();
        line(sprintf('Sync complete: %d imported, %d updated, %d skipped.', $result['imported'], $result['updated'], $result['skipped']));
        break;

    case 'help':
    default:
        line('Project Professor CLI');
        line('  php tools/professor.php list');
        line('  php tools/professor.php add      <github_url>');
        line('  php tools/professor.php status   <slug>');
        line('  php tools/professor.php analyze  <slug>');
        line('  php tools/professor.php validate [<slug>]');
        line('  php tools/professor.php sync');
        break;
}

function requireProject(ProjectRepository $projects, ?string $slug): array
{
    if ($slug === null) {
        fwrite(STDERR, "A project slug is required.\n");
        exit(2);
    }
    $project = $projects->findBySlug($slug);
    if ($project === null) {
        fwrite(STDERR, "Unknown project slug: {$slug}\n");
        exit(2);
    }
    return $project;
}
