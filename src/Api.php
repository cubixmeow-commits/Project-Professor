<?php

declare(strict_types=1);

namespace Professor;

/**
 * Read-only JSON API over the analysis queue.
 *
 * The queue lives in the server's SQLite index (populated when a repository is
 * added through the web app) and is NOT in git. A cloud coding agent working
 * from a fresh clone therefore cannot see it — so the deployed site exposes it
 * over HTTP. An agent queries this endpoint, picks up each pending repository,
 * analyzes it, and commits the artifacts back for deployment.
 *
 * This surface is deliberately read-only: it exposes only public repository URLs
 * and commits, never secrets, and never mutates state.
 */
final class Api
{
    public function __construct(
        private readonly ProjectRepository $projects,
        private readonly AnalysisJobRepository $jobs,
        private readonly string $projectsRoot = APP_ROOT . '/projects'
    ) {
    }

    /** Repositories that still need analysis (anything not yet complete). */
    public function queue(): array
    {
        $items = [];
        foreach ($this->projects->all() as $row) {
            if (($row['status'] ?? '') === 'complete') {
                continue;
            }
            $items[] = $this->queueItem($row);
        }
        return [
            'resource' => 'queue',
            'generated_at' => gmdate(DATE_ATOM),
            'freshness_note' => 'This queue reflects the server index at query time. Analyze each item against its live default-branch commit; provenance records the commit actually analyzed.',
            'instructions' => 'prompts/ANALYZE_REPOSITORY.md',
            'count' => count($items),
            'queue' => $items,
        ];
    }

    /** Every project with its high-level status (queue + already analyzed). */
    public function projects(): array
    {
        $items = [];
        foreach ($this->projects->all() as $row) {
            $items[] = [
                'slug' => $row['slug'],
                'github_url' => $row['github_url'],
                'status' => $row['status'],
                'commit' => $row['analyzed_commit'],
                'updated_at' => $row['updated_at'],
            ];
        }
        return [
            'resource' => 'projects',
            'generated_at' => gmdate(DATE_ATOM),
            'count' => count($items),
            'projects' => $items,
        ];
    }

    /** A machine-readable analysis brief for one project. */
    public function brief(string $slug): ?array
    {
        $row = $this->projects->findBySlug($slug);
        if ($row === null) {
            return null;
        }
        $artifacts = ProjectArtifacts::fromSlug($slug, $this->projectsRoot);
        $repo = $artifacts->repository();
        $job = $this->jobs->forProject((int) $row['id']);
        $stages = $artifacts->pipeline()['stages'] ?? array_fill_keys(ArtifactContract::STAGES, 'pending');

        return [
            'resource' => 'brief',
            'slug' => $slug,
            'target' => [
                'url' => $repo['url'] ?? $row['github_url'],
                'owner' => $row['owner'],
                'repository' => $row['repository'],
                'branch' => $repo['branch_analyzed'] ?? $row['default_branch'],
                'commit' => $repo['commit_analyzed'] ?? $row['analyzed_commit'],
            ],
            'paths' => [
                'instructions' => 'prompts/ANALYZE_REPOSITORY.md',
                'workspace' => 'projects/' . $slug,
                'manifest' => 'projects/' . $slug . '/project.json',
                'source_clone' => '.work/' . $slug . '/source',
                'validate_command' => 'php tools/professor.php validate ' . $slug,
            ],
            'pipeline' => [
                'status' => $artifacts->pipeline()['status'] ?? $row['status'],
                'stages' => $stages,
                'resume_from' => $this->resumeFrom($stages, $job),
            ],
            'hard_rules' => [
                'The external repository is READ-ONLY. Clone it into the source_clone path and never modify it.',
                'Do not copy the third-party repository into Project Professor; store references and analysis only.',
                'Ground every repository-specific claim in real source evidence.',
                'Use honest verification states: verified / supported / inferred / unknown.',
                'Set pipeline.status to "complete" only after validation passes with zero errors.',
            ],
        ];
    }

    private function queueItem(array $row): array
    {
        $slug = (string) $row['slug'];
        $artifacts = ProjectArtifacts::fromSlug($slug, $this->projectsRoot);
        $stages = $artifacts->pipeline()['stages'] ?? array_fill_keys(ArtifactContract::STAGES, 'pending');
        $job = $this->jobs->forProject((int) $row['id']);
        return [
            'slug' => $slug,
            'owner' => $row['owner'],
            'repository' => $row['repository'],
            'github_url' => $row['github_url'],
            'default_branch' => $row['default_branch'],
            'commit' => $row['analyzed_commit'],
            'status' => $row['status'],
            'job_status' => $job['status'] ?? 'queued',
            'last_successful_stage' => $job['last_successful_stage'] ?? null,
            'resume_from' => $this->resumeFrom($stages, $job),
            'workspace_exists' => $artifacts->exists(),
            'workspace_path' => 'projects/' . $slug,
            'source_clone_path' => '.work/' . $slug . '/source',
            'brief' => '?resource=brief&slug=' . rawurlencode($slug),
            'commands' => [
                'php tools/professor.php add ' . $row['github_url'],
                'php tools/professor.php analyze ' . $slug,
                'php tools/professor.php validate ' . $slug,
            ],
        ];
    }

    private function resumeFrom(array $stages, ?array $job): string
    {
        foreach (ArtifactContract::STAGES as $stage) {
            if (($stages[$stage] ?? 'pending') !== 'complete') {
                return $stage;
            }
        }
        return 'complete';
    }
}
