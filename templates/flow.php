<?php
use Professor\View;
/** @var \Professor\View $view */
/** @var array $project */
/** @var \Professor\ProjectArtifacts $artifacts */
/** @var int $understanding */
/** @var string $active */
/** @var array $flow */

echo $view->partial('_project_header', compact('project', 'artifacts', 'understanding', 'active'));

$edgesFrom = [];
foreach ($flow['edges'] ?? [] as $edge) {
    $edgesFrom[(string) ($edge['from'] ?? '')][] = $edge;
}
$nodes = $flow['nodes'] ?? [];
?>
<?= $view->partial('_provenance_banner', compact('artifacts')) ?>

<a class="back" href="<?= View::e($view->url(['project' => $project['id'], 'view' => 'flows'])) ?>">← All flows</a>
<div class="flow-detail-head">
    <h2 class="section-title"><?= View::e($flow['name'] ?? $flow['id']) ?></h2>
    <span class="verify verify-<?= View::e((string) ($flow['verification'] ?? 'unknown')) ?>"><?= View::e((string) ($flow['verification'] ?? 'unknown')) ?></span>
</div>
<p class="lede-sm"><?= View::e($flow['summary'] ?? '') ?></p>

<?php if (!empty($flow['concepts'])): ?>
    <p class="rel"><span>Concepts</span>
        <?php foreach ($flow['concepts'] as $conceptId): $c = $artifacts->concept((string) $conceptId); ?>
            <a class="chip" href="<?= View::e($view->url(['project' => $project['id'], 'view' => 'concepts']) . '#concept-' . rawurlencode((string) $conceptId)) ?>"><?= View::e($c['name'] ?? $conceptId) ?></a>
        <?php endforeach; ?>
    </p>
<?php endif; ?>

<ol class="flow-steps-list">
    <?php foreach ($nodes as $i => $node): $nid = (string) ($node['id'] ?? ''); ?>
        <li class="flow-step">
            <div class="flow-step-body">
                <h3><?= View::e($node['title'] ?? $nid) ?></h3>
                <?php if (!empty($node['detail'])): ?><p><?= View::e($node['detail']) ?></p><?php endif; ?>
                <?php if (!empty($node['uncertainty'])): ?><p class="uncertain">Uncertain: <?= View::e($node['uncertainty']) ?></p><?php endif; ?>
                <?php if (!empty($node['evidence'])): ?>
                    <ul class="files">
                        <?php foreach ($node['evidence'] as $file): ?><li class="mono"><?= View::e((string) $file) ?></li><?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
            <?php foreach ($edgesFrom[$nid] ?? [] as $edge): ?>
                <div class="flow-edge">
                    <span class="flow-edge-label"><?= View::e((string) ($edge['relationship'] ?? 'then')) ?> →</span>
                    <?php if (!empty($edge['explanation'])): ?><span><?= View::e($edge['explanation']) ?></span><?php endif; ?>
                </div>
            <?php endforeach; ?>
        </li>
    <?php endforeach; ?>
</ol>
