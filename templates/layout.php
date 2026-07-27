<?php
use Professor\View;
/** @var \Professor\View $view */
/** @var string $title */
/** @var string $body */
?><!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= View::e($title) ?></title>
    <meta name="description" content="Turn public GitHub repositories into durable, personalized software-engineering courses.">
    <link rel="stylesheet" href="<?= View::e($view->asset('assets/app.css')) ?>">
</head>
<body>
<header class="topbar">
    <a class="brand" href="<?= View::e($view->url()) ?>" aria-label="Project Professor home"><span>PP</span><?= View::e($view->appName()) ?></a>
    <div class="status"><i></i> The repository is the textbook</div>
</header>
<main>
<?= $body ?>
</main>
<footer class="footer">Project Professor <span>·</span> The repository is the textbook.</footer>
</body>
</html>
