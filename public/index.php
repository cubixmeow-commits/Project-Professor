<?php

declare(strict_types=1);

require dirname(__DIR__) . '/bootstrap.php';

use Professor\ArtifactBuilder;
use Professor\Config;
use Professor\Database;
use Professor\GitHubRepository;
use Professor\ProjectRepository;

session_start();

$database = new Database();
$projects = new ProjectRepository($database->connection());
$error = null;
$basePath = rtrim(str_replace('\\', '/', dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '/'))), '/');
$basePath = $basePath === '.' ? '' : $basePath;
$assetVersion = (string) (filemtime(__DIR__ . '/assets/app.css') ?: time());

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = (string) ($_POST['csrf_token'] ?? '');
    if (!hash_equals((string) ($_SESSION['csrf_token'] ?? ''), $token)) {
        $error = 'Your session expired. Refresh the page and try again.';
    } else {
        try {
            $metadata = (new GitHubRepository())->fetch((string) ($_POST['repository_url'] ?? ''));
            $existing = $projects->findByUrl($metadata['github_url']);
            if ($existing !== null) {
                header('Location: ' . $basePath . '/?project=' . $existing['id']);
                exit;
            }
            $artifactPath = (new ArtifactBuilder())->create($metadata);
            $id = $projects->create($metadata, $artifactPath);
            header('Location: ' . $basePath . '/?project=' . $id . '&created=1');
            exit;
        } catch (Throwable $exception) {
            $error = $exception->getMessage();
        }
    }
}

$_SESSION['csrf_token'] = bin2hex(random_bytes(24));
$selected = isset($_GET['project']) ? $projects->find((int) $_GET['project']) : null;
$library = $projects->all();
$appName = Config::get('APP_NAME', 'Project Professor');

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($appName) ?> — Your software library</title>
    <meta name="description" content="Turn public GitHub repositories into durable learning projects.">
    <link rel="stylesheet" href="<?= e($basePath) ?>/assets/app.css?v=<?= e($assetVersion) ?>">
</head>
<body>
<header class="topbar">
    <a class="brand" href="<?= e($basePath) ?>/" aria-label="Project Professor home"><span>PP</span><?= e($appName) ?></a>
    <div class="status"><i></i> Local-first library</div>
</header>

<main>
    <section class="hero">
        <div>
            <p class="eyebrow">Your software engineering curriculum</p>
            <h1>Learn the codebases<br>you care about.</h1>
            <p class="lede">Give Professor a public GitHub repository. It creates a durable learning project, ready for architecture analysis, concept mapping, and curriculum generation.</p>
        </div>
        <form class="intake" method="post">
            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
            <label for="repository_url">Add a repository</label>
            <div class="url-row">
                <input id="repository_url" name="repository_url" type="url" required
                       placeholder="https://github.com/owner/repository"
                       value="<?= e((string) ($_POST['repository_url'] ?? '')) ?>">
                <button type="submit">Create project <span>→</span></button>
            </div>
            <p>Public GitHub repositories only. Professor never modifies the source.</p>
            <?php if ($error !== null): ?><div class="error" role="alert"><?= e($error) ?></div><?php endif; ?>
        </form>
    </section>

    <?php if ($selected !== null): ?>
        <section class="project-detail">
            <div>
                <p class="eyebrow"><?= isset($_GET['created']) ? 'Project created' : 'Project overview' ?></p>
                <h2><?= e($selected['owner'] . ' / ' . $selected['repository']) ?></h2>
                <p><?= e($selected['description'] ?: 'No repository description provided.') ?></p>
            </div>
            <div class="detail-grid">
                <div><span>Status</span><strong><?= e(ucfirst($selected['status'])) ?></strong></div>
                <div><span>Branch</span><strong><?= e($selected['default_branch']) ?></strong></div>
                <div><span>Language</span><strong><?= e($selected['primary_language'] ?: 'Mixed') ?></strong></div>
                <div><span>Understanding</span><strong>0%</strong></div>
            </div>
            <div class="pipeline">
                <span class="done">Repository model</span><i></i>
                <span>System analysis</span><i></i>
                <span>Concept graph</span><i></i>
                <span>Curriculum</span>
            </div>
        </section>
    <?php endif; ?>

    <section class="library">
        <div class="section-heading">
            <div>
                <p class="eyebrow">Projects library</p>
                <h2><?= count($library) ?> <?= count($library) === 1 ? 'repository' : 'repositories' ?> in your curriculum</h2>
            </div>
            <span class="count"><?= count($library) ?></span>
        </div>

        <?php if ($library === []): ?>
            <div class="empty">
                <div class="book">01</div>
                <h3>Your first shelf is waiting.</h3>
                <p>Add a public repository above. Professor will capture its identity and prepare the learning workspace.</p>
            </div>
        <?php else: ?>
            <div class="cards">
                <?php foreach ($library as $project): ?>
                    <a class="card" href="<?= e($basePath) ?>/?project=<?= (int) $project['id'] ?>">
                        <div class="card-top">
                            <span class="repo-mark"><?= e(strtoupper(substr($project['repository'], 0, 2))) ?></span>
                            <span class="ready"><?= e($project['status']) ?></span>
                        </div>
                        <p><?= e($project['owner']) ?></p>
                        <h3><?= e($project['repository']) ?></h3>
                        <div class="meter"><span style="width: 0%"></span></div>
                        <footer><span>Repository understanding</span><strong>0%</strong></footer>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</main>

<footer class="footer">Project Professor <span>·</span> The repository is the textbook.</footer>
</body>
</html>
