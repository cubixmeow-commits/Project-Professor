<?php
use Professor\View;
/** @var \Professor\ProjectArtifacts $artifacts */
$provenance = $artifacts->provenance();
$note = (string) ($provenance['freshness_note'] ?? '');
if ($note === '') {
    return;
}
?>
<div class="freshness" role="note">
    <strong>Freshness</strong>
    <span><?= View::e($note) ?></span>
</div>
