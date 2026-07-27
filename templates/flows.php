<?php
use Professor\View;
/** @var \Professor\View $view */
/** @var array $project */
/** @var \Professor\ProjectArtifacts $artifacts */
/** @var int $understanding */
/** @var string $active */

echo $view->partial('_project_header', compact('project', 'artifacts', 'understanding', 'active'));
$flows = $artifacts->flows();
?>
<?= $view->partial('_provenance_banner', compact('artifacts')) ?>

<div class="page-intro">
    <h2 class="section-title">Important behaviors</h2>
    <p>Each flow traces one important behavior through the actual source. Open a flow to follow it step by step, with the files that implement each step.</p>
</div>

<?php if ($flows === []): ?>
    <div class="notice"><h2>No flows analyzed yet</h2><p>Run the analysis workflow to trace this repository's important behaviors through its source.</p></div>
<?php else: ?>
    <div class="flow-list">
        <?php foreach ($flows as $flow): ?>
            <a class="flow-card" href="<?= View::e($view->url(['project' => $project['id'], 'view' => 'flows', 'flow' => $flow['id']])) ?>">
                <div class="flow-card-head">
                    <h3><?= View::e($flow['name'] ?? $flow['id']) ?></h3>
                    <span class="verify verify-<?= View::e((string) ($flow['verification'] ?? 'unknown')) ?>"><?= View::e((string) ($flow['verification'] ?? 'unknown')) ?></span>
                </div>
                <p><?= View::e($flow['summary'] ?? '') ?></p>
                <span class="flow-steps"><?= count($flow['nodes'] ?? []) ?> steps →</span>
            </a>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
