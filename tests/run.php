<?php

declare(strict_types=1);

require dirname(__DIR__) . '/bootstrap.php';

use Professor\ArtifactBuilder;
use Professor\Database;
use Professor\GitHubRepository;
use Professor\ProjectRepository;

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

$parsed = GitHubRepository::parseUrl('https://github.com/openai/openai-php.git');
check($parsed === ['owner' => 'openai', 'repository' => 'openai-php'], 'GitHub URLs are normalized');

try {
    GitHubRepository::parseUrl('https://example.com/not-github');
    check(false, 'Invalid hosts are rejected');
} catch (InvalidArgumentException) {
    check(true, 'Invalid hosts are rejected');
}

$temp = sys_get_temp_dir() . '/project-professor-' . bin2hex(random_bytes(5));
mkdir($temp, 0775, true);
$database = new Database($temp . '/test.sqlite');
$repository = new ProjectRepository($database->connection());
$metadata = [
    'owner' => 'example',
    'repository' => 'learning-repo',
    'github_url' => 'https://github.com/example/learning-repo',
    'description' => 'A test repository',
    'default_branch' => 'main',
    'analyzed_commit' => str_repeat('a', 40),
    'primary_language' => 'PHP',
    'languages' => ['PHP', 'CSS'],
    'license_name' => 'MIT License',
    'repository_size_kb' => 120,
    'stars' => 2,
];
$artifact = (new ArtifactBuilder($temp . '/projects'))->create($metadata);
$id = $repository->create($metadata, $artifact);
$project = $repository->find($id);

check($project !== null && $project['repository'] === 'learning-repo', 'Project metadata persists in SQLite');
check(is_file($artifact . '/project.json'), 'Project manifest is created');
check(is_file($artifact . '/analysis/flows.json'), 'Analysis contract is created');
check(is_file($artifact . '/curriculum/module-01/README.md'), 'Curriculum contract is created');
check(is_file($artifact . '/progress/learner.json'), 'Learner progress contract is created');

echo "\n{$passed} checks passed.\n";
