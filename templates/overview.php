<?php
use Professor\View;
/** @var \Professor\View $view */
/** @var array $project */
/** @var \Professor\ProjectArtifacts $artifacts */
/** @var int $understanding */
/** @var int $totalLessons */
/** @var array $completedLessons */
/** @var array|null $job */
/** @var string $active */
/** @var bool $created */

use Professor\Markdown;

echo $view->partial('_project_header', compact('project', 'artifacts', 'understanding', 'active'));

$repo = $artifacts->repository();
$status = (string) ($project['status'] ?? 'needs_analysis');
$overview = $artifacts->overviewMarkdown();
$hasOverview = trim($overview) !== '' && !str_contains($overview, 'pending analysis');

// Find the next incomplete lesson to continue.
$continue = null;
foreach ($artifacts->modules() as $module) {
    foreach ($module['lessons'] ?? [] as $lesson) {
        if (!isset($completedLessons[(string) $lesson['id']])) {
            $continue = ['module' => $module, 'lesson' => $lesson];
            break 2;
        }
    }
}
?>

<?php if ($created): ?>
    <div class="banner-success">Project created. Its analysis workspace is ready for a coding agent to study the repository.</div>
<?php endif; ?>

<?= $view->partial('_provenance_banner', compact('artifacts')) ?>

<div class="two-col">
    <div class="col-main">
        <?php if ($status !== 'complete' && !$hasOverview): ?>
            <div class="notice">
                <h2>This repository is waiting to be analyzed</h2>
                <p>Project Professor has captured the repository's identity and prepared a durable analysis workspace, but no source has been studied yet. Run the documented analysis workflow with a coding agent to build the understanding model and curriculum.</p>
                <p class="mono">php tools/professor.php analyze <?= View::e($project['slug']) ?></p>
            </div>
        <?php else: ?>
            <article class="prose">
                <?= Markdown::render($overview) ?>
            </article>
        <?php endif; ?>
    </div>

    <aside class="col-side">
        <div class="facts">
            <h3>Repository</h3>
            <dl>
                <dt>Owner</dt><dd><?= View::e($repo['owner'] ?? $project['owner']) ?></dd>
                <dt>Language</dt><dd><?= View::e($repo['primary_language'] ?? ($project['primary_language'] ?: 'Mixed')) ?></dd>
                <dt>Branch</dt><dd><?= View::e($repo['branch_analyzed'] ?? $project['default_branch']) ?></dd>
                <dt>Commit</dt><dd class="mono"><?= View::e(substr((string) ($repo['commit_analyzed'] ?? $project['analyzed_commit']), 0, 12) ?: '—') ?></dd>
                <?php if (!empty($repo['license'])): ?><dt>License</dt><dd><?= View::e($repo['license']) ?></dd><?php endif; ?>
                <dt>Source</dt><dd><a href="<?= View::e($repo['url'] ?? $project['github_url']) ?>" rel="noopener">GitHub ↗</a></dd>
            </dl>
        </div>

        <div class="facts">
            <h3>Your progress</h3>
            <dl>
                <dt>Understanding</dt><dd><?= (int) $understanding ?>%</dd>
                <dt>Lessons done</dt><dd><?= count($completedLessons) ?> / <?= (int) $totalLessons ?></dd>
                <dt>Concepts</dt><dd><?= count($artifacts->concepts()) ?></dd>
                <dt>Flows</dt><dd><?= count($artifacts->flows()) ?></dd>
            </dl>
            <?php if ($continue !== null): ?>
                <a class="btn" href="<?= View::e($view->url(['project' => $project['id'], 'view' => 'lesson', 'lesson' => $continue['lesson']['id']])) ?>">
                    Continue learning →
                </a>
            <?php elseif ($totalLessons > 0): ?>
                <p class="done-note">You've completed every lesson in this course.</p>
            <?php endif; ?>
        </div>
    </aside>
</div>
