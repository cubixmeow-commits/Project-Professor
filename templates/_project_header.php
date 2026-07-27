<?php
use Professor\View;
/** @var \Professor\View $view */
/** @var array $project */
/** @var \Professor\ProjectArtifacts $artifacts */
/** @var int $understanding */
/** @var string $active */

$statusLabels = [
    'needs_analysis' => 'Needs analysis',
    'in_progress' => 'Analysis in progress',
    'analyzing' => 'Analysis in progress',
    'complete' => 'Analyzed',
    'failed' => 'Analysis failed',
];
$status = (string) ($project['status'] ?? 'needs_analysis');
$tabs = [
    'overview' => 'Overview',
    'architecture' => 'Architecture',
    'flows' => 'Flows',
    'concepts' => 'Concepts',
    'curriculum' => 'Curriculum',
    'provenance' => 'Provenance',
];
?>
<section class="project-head">
    <div class="project-head-top">
        <div>
            <a class="back" href="<?= View::e($view->url()) ?>">← Library</a>
            <h1><?= View::e($project['owner'] . ' / ' . $project['repository']) ?></h1>
        </div>
        <div class="project-head-meta">
            <span class="pill pill-<?= View::e($status) ?>"><?= View::e($statusLabels[$status] ?? ucfirst($status)) ?></span>
            <div class="understanding">
                <span><?= (int) $understanding ?>% understood</span>
                <div class="meter"><span style="width: <?= (int) $understanding ?>%"></span></div>
            </div>
        </div>
    </div>
    <nav class="tabs" aria-label="Project sections">
        <?php foreach ($tabs as $key => $label): ?>
            <a class="tab<?= $active === $key || ($active === 'lesson' && $key === 'curriculum') || ($active === 'flow' && $key === 'flows') ? ' active' : '' ?>"
               href="<?= View::e($view->url(['project' => $project['id'], 'view' => $key])) ?>"><?= View::e($label) ?></a>
        <?php endforeach; ?>
    </nav>
</section>
