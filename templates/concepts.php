<?php
use Professor\View;
/** @var \Professor\View $view */
/** @var array $project */
/** @var \Professor\ProjectArtifacts $artifacts */
/** @var int $understanding */
/** @var string $active */
/** @var array $learnerConcepts */

echo $view->partial('_project_header', compact('project', 'artifacts', 'understanding', 'active'));
$concepts = $artifacts->concepts();
$byId = [];
foreach ($concepts as $c) {
    $byId[(string) ($c['id'] ?? '')] = $c;
}
$order = ['foundational' => 0, 'important' => 1, 'supporting' => 2, 'optional' => 3];
usort($concepts, static fn ($a, $b) => ($order[$a['importance'] ?? 'optional'] ?? 9) <=> ($order[$b['importance'] ?? 'optional'] ?? 9));
?>
<?= $view->partial('_provenance_banner', compact('artifacts')) ?>

<div class="page-intro">
    <h2 class="section-title">Engineering concepts</h2>
    <p>The software-engineering concepts you need in order to understand this repository — each grounded in real source evidence, ordered from foundational to optional.</p>
</div>

<?php if ($concepts === []): ?>
    <div class="notice"><h2>No concepts extracted yet</h2><p>Run the analysis workflow to extract the concepts this repository demonstrates.</p></div>
<?php else: ?>
    <div class="concept-grid">
        <?php foreach ($concepts as $concept): $cid = (string) ($concept['id'] ?? ''); ?>
            <article class="concept" id="concept-<?= View::e($cid) ?>">
                <div class="concept-top">
                    <h3><?= View::e($concept['name'] ?? $cid) ?></h3>
                    <span class="badge badge-<?= View::e((string) ($concept['importance'] ?? 'optional')) ?>"><?= View::e((string) ($concept['importance'] ?? 'optional')) ?></span>
                </div>
                <p class="def"><?= View::e($concept['definition'] ?? '') ?></p>
                <?php if (!empty($concept['why_it_matters'])): ?>
                    <p class="why"><strong>Why it matters here:</strong> <?= View::e($concept['why_it_matters']) ?></p>
                <?php endif; ?>
                <div class="concept-meta">
                    <?php if (!empty($concept['difficulty'])): ?><span>Difficulty: <?= View::e((string) $concept['difficulty']) ?></span><?php endif; ?>
                    <span class="verify verify-<?= View::e((string) ($concept['verification'] ?? 'unknown')) ?>"><?= View::e((string) ($concept['verification'] ?? 'unknown')) ?></span>
                    <?php if (isset($learnerConcepts[$cid])): ?>
                        <span class="familiar" title="From your cross-project learner model">Seen before · confidence <?= (int) $learnerConcepts[$cid]['confidence'] ?>/5</span>
                    <?php endif; ?>
                </div>
                <?php if (!empty($concept['prerequisites'])): ?>
                    <p class="rel"><span>Prerequisites</span>
                        <?php foreach ($concept['prerequisites'] as $pid): ?>
                            <a class="chip" href="#concept-<?= View::e((string) $pid) ?>"><?= View::e($byId[(string) $pid]['name'] ?? $pid) ?></a>
                        <?php endforeach; ?>
                    </p>
                <?php endif; ?>
                <?php if (!empty($concept['evidence'])): ?>
                    <ul class="files">
                        <?php foreach ($concept['evidence'] as $file): ?><li class="mono"><?= View::e((string) $file) ?></li><?php endforeach; ?>
                    </ul>
                <?php endif; ?>
                <?php if (!empty($concept['examples'])): ?>
                    <ul class="examples">
                        <?php foreach ($concept['examples'] as $ex): ?><li><?= View::e((string) $ex) ?></li><?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
