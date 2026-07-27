<?php
use Professor\View;
/** @var \Professor\View $view */
/** @var array $project */
/** @var \Professor\ProjectArtifacts $artifacts */
/** @var int $understanding */
/** @var string $active */

use Professor\Markdown;

echo $view->partial('_project_header', compact('project', 'artifacts', 'understanding', 'active'));
$components = $artifacts->components();
$architecture = $artifacts->architectureMarkdown();
$hasArchitecture = trim($architecture) !== '' && !str_contains($architecture, 'pending');
?>
<?= $view->partial('_provenance_banner', compact('artifacts')) ?>

<?php if (!$hasArchitecture && $components === []): ?>
    <div class="notice"><h2>Architecture not analyzed yet</h2><p>Run the analysis workflow to model this repository's components and how they relate.</p></div>
<?php else: ?>
    <?php if ($hasArchitecture): ?>
        <article class="prose"><?= Markdown::render($architecture) ?></article>
    <?php endif; ?>

    <?php if ($components !== []): ?>
        <h2 class="section-title">Components</h2>
        <div class="component-grid">
            <?php foreach ($components as $component): ?>
                <div class="component">
                    <div class="component-top">
                        <h3><?= View::e($component['name'] ?? $component['id']) ?></h3>
                        <?php $vs = (string) ($component['verification'] ?? 'unknown'); ?>
                        <span class="verify verify-<?= View::e($vs) ?>"><?= View::e($vs) ?></span>
                    </div>
                    <?php if (!empty($component['type'])): ?><p class="tagline"><?= View::e($component['type']) ?><?php if (!empty($component['learner_importance'])): ?> · <?= View::e($component['learner_importance']) ?><?php endif; ?></p><?php endif; ?>
                    <p><?= View::e($component['purpose'] ?? '') ?></p>
                    <?php if (!empty($component['important_files'])): ?>
                        <ul class="files">
                            <?php foreach ($component['important_files'] as $file): ?><li class="mono"><?= View::e((string) $file) ?></li><?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                    <?php if (!empty($component['depends_on'])): ?>
                        <p class="rel"><span>Depends on</span> <?= View::e(implode(', ', $component['depends_on'])) ?></p>
                    <?php endif; ?>
                    <?php if (!empty($component['used_by'])): ?>
                        <p class="rel"><span>Used by</span> <?= View::e(implode(', ', $component['used_by'])) ?></p>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
<?php endif; ?>
