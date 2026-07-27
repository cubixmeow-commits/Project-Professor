<?php
use Professor\View;
/** @var \Professor\View $view */
/** @var array $library */
/** @var string|null $error */
/** @var string $submitted */
?>
<section class="hero">
    <div>
        <p class="eyebrow">Your software engineering curriculum</p>
        <h1>Learn the codebases<br>you care about.</h1>
        <p class="lede">Give Professor a public GitHub repository. A coding agent studies the actual source, builds a durable understanding model, and turns it into a repository-specific course — architecture, flows, concepts, and lessons grounded in real code.</p>
    </div>
    <form class="intake" method="post" action="<?= View::e($view->url()) ?>">
        <input type="hidden" name="csrf_token" value="<?= View::e($view->csrfToken()) ?>">
        <input type="hidden" name="action" value="add_repo">
        <label for="repository_url">Add a repository</label>
        <div class="url-row">
            <input id="repository_url" name="repository_url" type="url" required
                   placeholder="https://github.com/owner/repository"
                   value="<?= View::e($submitted) ?>">
            <button type="submit">Create project <span>→</span></button>
        </div>
        <p>Public GitHub repositories only. Professor never modifies the source.</p>
        <?php if ($error !== null): ?><div class="error" role="alert"><?= View::e($error) ?></div><?php endif; ?>
    </form>
</section>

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
            <p>Add a public repository above. Professor captures its identity, prepares the analysis workspace, and marks it ready for a coding agent to study.</p>
        </div>
    <?php else: ?>
        <div class="cards">
            <?php foreach ($library as $project): ?>
                <?php
                    $status = (string) $project['status'];
                    $statusLabel = $status === 'complete' ? 'analyzed' : str_replace('_', ' ', $status);
                ?>
                <a class="card" href="<?= View::e($view->url(['project' => $project['id']])) ?>">
                    <div class="card-top">
                        <span class="repo-mark"><?= View::e(strtoupper(substr((string) $project['repository'], 0, 2))) ?></span>
                        <span class="ready"><?= View::e($statusLabel) ?></span>
                    </div>
                    <p><?= View::e($project['owner']) ?></p>
                    <h3><?= View::e($project['repository']) ?></h3>
                    <div class="meter"><span style="width: <?= (int) $project['understanding'] ?>%"></span></div>
                    <footer><span>Repository understanding</span><strong><?= (int) $project['understanding'] ?>%</strong></footer>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
