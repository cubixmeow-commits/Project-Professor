<?php
use Professor\View;
/** @var \Professor\View $view */
/** @var array $project */
/** @var \Professor\ProjectArtifacts $artifacts */
/** @var int $understanding */
/** @var string $active */
/** @var array $module */
/** @var array $lesson */
/** @var bool $lessonComplete */
/** @var array $exercises */
/** @var bool $justCompleted */

use Professor\Markdown;

echo $view->partial('_project_header', compact('project', 'artifacts', 'understanding', 'active'));

// Flatten lessons for prev/next navigation.
$flat = [];
foreach ($artifacts->modules() as $m) {
    foreach ($m['lessons'] ?? [] as $l) {
        $flat[] = ['module' => $m, 'lesson' => $l];
    }
}
$index = null;
foreach ($flat as $i => $entry) {
    if (($entry['lesson']['id'] ?? null) === ($lesson['id'] ?? '')) {
        $index = $i;
        break;
    }
}
$prev = $index !== null && $index > 0 ? $flat[$index - 1] : null;
$next = $index !== null && $index < count($flat) - 1 ? $flat[$index + 1] : null;

// Exercises relevant to this lesson (fall back to all module exercises).
$lessonExercises = array_values(array_filter($exercises, static function (array $ex) use ($lesson): bool {
    $tagged = $ex['lessons'] ?? null;
    return !is_array($tagged) || $tagged === [] || in_array($lesson['id'] ?? '', $tagged, true);
}));
?>
<?= $view->partial('_provenance_banner', compact('artifacts')) ?>

<a class="back" href="<?= View::e($view->url(['project' => $project['id'], 'view' => 'curriculum'])) ?>">← <?= View::e($module['title'] ?? 'Curriculum') ?></a>

<?php if ($justCompleted): ?><div class="banner-success">Lesson marked complete. Your understanding and learner model were updated.</div><?php endif; ?>

<article class="prose lesson-prose">
    <?= Markdown::render($artifacts->lessonMarkdown($module, $lesson)) ?>
</article>

<?php if (!empty($lesson['concepts'])): ?>
    <p class="rel"><span>Concepts in this lesson</span>
        <?php foreach ($lesson['concepts'] as $cid): $c = $artifacts->concept((string) $cid); ?>
            <a class="chip" href="<?= View::e($view->url(['project' => $project['id'], 'view' => 'concepts']) . '#concept-' . rawurlencode((string) $cid)) ?>"><?= View::e($c['name'] ?? $cid) ?></a>
        <?php endforeach; ?>
    </p>
<?php endif; ?>

<?php if ($lessonExercises !== []): ?>
    <section class="exercises">
        <h2 class="section-title">Check your understanding</h2>
        <?php foreach ($lessonExercises as $ex): ?>
            <details class="exercise">
                <summary>
                    <span class="ex-type"><?= View::e((string) ($ex['type'] ?? 'exercise')) ?></span>
                    <?= View::e($ex['prompt'] ?? '') ?>
                </summary>
                <div class="exercise-body">
                    <?php if (!empty($ex['evidence'])): ?>
                        <p class="rel"><span>Look at</span> <?php foreach ($ex['evidence'] as $f): ?><code class="mono"><?= View::e((string) $f) ?></code> <?php endforeach; ?></p>
                    <?php endif; ?>
                    <?php if (!empty($ex['expected'])): ?>
                        <p><strong>What a strong answer covers:</strong> <?= View::e($ex['expected']) ?></p>
                    <?php endif; ?>
                    <?php if (!empty($ex['rubric'])): ?>
                        <ul><?php foreach ((array) $ex['rubric'] as $r): ?><li><?= View::e((string) $r) ?></li><?php endforeach; ?></ul>
                    <?php endif; ?>
                    <p class="self-assess">Self-assessed. Answer it in your head or in code, then reveal what a strong answer covers.</p>
                </div>
            </details>
        <?php endforeach; ?>
    </section>
<?php endif; ?>

<section class="complete-box">
    <?php if ($lessonComplete): ?>
        <p class="done-note">✓ You've completed this lesson.</p>
    <?php endif; ?>
    <form method="post" action="<?= View::e($view->url()) ?>">
        <input type="hidden" name="csrf_token" value="<?= View::e($view->csrfToken()) ?>">
        <input type="hidden" name="action" value="complete_lesson">
        <input type="hidden" name="project" value="<?= (int) $project['id'] ?>">
        <input type="hidden" name="module" value="<?= View::e((string) $module['id']) ?>">
        <input type="hidden" name="lesson" value="<?= View::e((string) $lesson['id']) ?>">
        <label for="self_rating">How confident are you with this lesson's concepts?</label>
        <div class="rate-row">
            <select id="self_rating" name="self_rating">
                <option value="1">1 — Shaky</option>
                <option value="2">2</option>
                <option value="3" selected>3 — Okay</option>
                <option value="4">4</option>
                <option value="5">5 — Confident</option>
            </select>
            <button type="submit"><?= $lessonComplete ? 'Update' : 'Mark complete' ?> →</button>
        </div>
    </form>
</section>

<nav class="lesson-nav">
    <?php if ($prev !== null): ?>
        <a href="<?= View::e($view->url(['project' => $project['id'], 'view' => 'lesson', 'lesson' => $prev['lesson']['id']])) ?>">← <?= View::e($prev['lesson']['title'] ?? 'Previous') ?></a>
    <?php else: ?><span></span><?php endif; ?>
    <?php if ($next !== null): ?>
        <a href="<?= View::e($view->url(['project' => $project['id'], 'view' => 'lesson', 'lesson' => $next['lesson']['id']])) ?>"><?= View::e($next['lesson']['title'] ?? 'Next') ?> →</a>
    <?php endif; ?>
</nav>
