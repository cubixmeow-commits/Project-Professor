<?php
use Professor\View;
/** @var \Professor\View $view */
/** @var array $project */
/** @var \Professor\ProjectArtifacts $artifacts */
/** @var int $understanding */
/** @var array $completedLessons */
/** @var string $active */

echo $view->partial('_project_header', compact('project', 'artifacts', 'understanding', 'active'));
$curriculum = $artifacts->curriculum();
$modules = $artifacts->modules();
?>
<?= $view->partial('_provenance_banner', compact('artifacts')) ?>

<div class="page-intro">
    <h2 class="section-title"><?= View::e($curriculum['title'] ?? 'Curriculum') ?></h2>
    <?php if (!empty($curriculum['summary'])): ?><p><?= View::e($curriculum['summary']) ?></p><?php endif; ?>
</div>

<?php if ($modules === []): ?>
    <div class="notice"><h2>No curriculum yet</h2><p>The curriculum is generated after analysis validates. Run the analysis workflow to build it.</p></div>
<?php else: ?>
    <div class="modules">
        <?php foreach ($modules as $mi => $module): ?>
            <section class="module">
                <div class="module-head">
                    <span class="module-num"><?= str_pad((string) ($mi + 1), 2, '0', STR_PAD_LEFT) ?></span>
                    <div>
                        <h3><?= View::e($module['title'] ?? $module['id']) ?></h3>
                        <?php if (!empty($module['summary'])): ?><p><?= View::e($module['summary']) ?></p><?php endif; ?>
                    </div>
                </div>
                <ol class="lessons">
                    <?php foreach ($module['lessons'] ?? [] as $lesson): $done = isset($completedLessons[(string) $lesson['id']]); ?>
                        <li class="lesson-row<?= $done ? ' done' : '' ?>">
                            <a href="<?= View::e($view->url(['project' => $project['id'], 'view' => 'lesson', 'lesson' => $lesson['id']])) ?>">
                                <span class="check"><?= $done ? '✓' : '' ?></span>
                                <span class="lesson-title"><?= View::e($lesson['title'] ?? $lesson['id']) ?></span>
                                <?php if (!empty($lesson['summary'])): ?><span class="lesson-sum"><?= View::e($lesson['summary']) ?></span><?php endif; ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ol>
            </section>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
