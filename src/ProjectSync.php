<?php

declare(strict_types=1);

namespace Professor;

/**
 * Reconciles durable artifacts on disk into the SQLite index.
 *
 * The end-to-end workflow is: a coding agent generates and commits artifacts
 * under projects/<slug>/, the repository is deployed, and the hosted app must
 * then show the new learning project. The database is not committed, so the app
 * discovers projects by scanning their manifests and upserting index rows. This
 * keeps the artifacts as the single source of truth while SQLite stays a
 * fast, rebuildable index.
 */
final class ProjectSync
{
    public function __construct(
        private readonly ProjectRepository $projects,
        private readonly string $root = APP_ROOT . '/projects'
    ) {
    }

    /**
     * @return array{imported:int,updated:int,skipped:int}
     */
    public function run(): array
    {
        $imported = 0;
        $updated = 0;
        $skipped = 0;

        foreach (glob($this->root . '/*/project.json') ?: [] as $manifestPath) {
            $decoded = json_decode((string) file_get_contents($manifestPath), true);
            if (!is_array($decoded)) {
                $skipped++;
                continue;
            }
            $artifactPath = dirname($manifestPath);
            try {
                $slug = (string) ($decoded['slug'] ?? '');
                $before = $slug !== '' ? $this->projects->findBySlug($slug) : null;
                $this->projects->syncFromManifest($decoded, $artifactPath);
                if ($before === null) {
                    $imported++;
                } else {
                    $updated++;
                }
            } catch (\Throwable) {
                $skipped++;
            }
        }

        return ['imported' => $imported, 'updated' => $updated, 'skipped' => $skipped];
    }
}
