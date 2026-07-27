<?php

declare(strict_types=1);

namespace Professor;

/**
 * Seeds the durable artifact workspace for a newly added repository.
 *
 * The workspace is created honest and empty: every artifact is valid JSON or
 * Markdown, but nothing claims analysis has happened. Verification states are
 * "unknown", the pipeline is "needs_analysis", and provenance records only what
 * GitHub told us. A coding agent later fills these files in; the builder never
 * overwrites an artifact that already exists, so re-adding a repository can
 * never destroy prior analysis.
 */
final class ArtifactBuilder
{
    public function __construct(private readonly string $root = APP_ROOT . '/projects')
    {
    }

    public function create(array $metadata): string
    {
        $slug = ArtifactContract::slug($metadata['owner'], $metadata['repository']);
        $base = $this->root . '/' . $slug;

        foreach (['source', 'analysis', 'knowledge', 'curriculum', 'progress'] as $directory) {
            $path = $base . '/' . $directory;
            if (!is_dir($path) && !mkdir($path, 0775, true) && !is_dir($path)) {
                throw new \RuntimeException('Unable to create the project artifact workspace.');
            }
        }

        $now = gmdate(DATE_ATOM);
        $commit = (string) ($metadata['analyzed_commit'] ?? '');

        $manifest = [
            'schema_version' => ArtifactContract::SCHEMA_VERSION,
            'slug' => $slug,
            'repository' => [
                'url' => $metadata['github_url'],
                'owner' => $metadata['owner'],
                'name' => $metadata['repository'],
                'description' => $metadata['description'] ?? null,
                'default_branch' => $metadata['default_branch'],
                'branch_analyzed' => $metadata['default_branch'],
                'commit_analyzed' => $commit,
                'primary_language' => $metadata['primary_language'] ?? null,
                'languages' => array_values($metadata['languages'] ?? []),
                'frameworks' => [],
                'license' => $metadata['license_name'] ?? null,
                'size_kb' => (int) ($metadata['repository_size_kb'] ?? 0),
                'stars' => (int) ($metadata['stars'] ?? 0),
            ],
            'provenance' => [
                'source_repository' => $metadata['github_url'],
                'branch' => $metadata['default_branch'],
                'commit_analyzed' => $commit,
                'analyzed_at' => null,
                'analyzed_by' => null,
                'analysis_scope' => 'Not yet analyzed. Only repository metadata has been captured.',
                'verification_summary' => 'No source has been read yet.',
                'updates_automatically' => false,
                'freshness_note' => $commit === ''
                    ? 'This project has not been analyzed yet.'
                    : ArtifactContract::freshnessNote($commit, $now),
            ],
            'pipeline' => [
                'status' => 'needs_analysis',
                'stages' => array_fill_keys(ArtifactContract::STAGES, 'pending'),
            ],
            'created_at' => $now,
            'updated_at' => $now,
        ];

        $this->seedJson($base . '/project.json', $manifest);

        // Source: references and provenance, never a blind copy of the repo.
        $this->seedJson($base . '/source/snapshot.json', [
            'note' => 'Project Professor stores references and analysis, not a copy of the source repository. The external repository is read-only.',
            'commit_analyzed' => $commit,
            'inspected_paths' => [],
            'structure_summary' => 'pending',
        ]);

        // Analysis stage artifacts.
        $this->seedMarkdown($base . '/analysis/overview.md', 'Overview', 'What this software is — pending analysis.');
        $this->seedMarkdown($base . '/analysis/architecture.md', 'Architecture', 'How the software is put together — pending analysis.');
        $this->seedMarkdown($base . '/analysis/risks.md', 'Risks & failure modes', 'Risk analysis is pending.');
        $this->seedJson($base . '/analysis/components.json', []);
        $this->seedJson($base . '/analysis/flows.json', []);
        $this->seedJson($base . '/analysis/dependencies.json', [
            'languages' => array_values($metadata['languages'] ?? []),
            'frameworks' => [],
            'runtime' => [],
            'external_services' => [],
            'build_tools' => [],
            'packages' => [],
        ]);
        $this->seedJson($base . '/analysis/glossary.json', []);
        $this->seedJson($base . '/analysis/provenance.json', $manifest['provenance']);

        // Knowledge stage artifacts.
        $this->seedJson($base . '/knowledge/concepts.json', []);
        $this->seedJson($base . '/knowledge/graph.json', ['nodes' => [], 'edges' => []]);
        $this->seedJson($base . '/knowledge/prerequisites.json', ['nodes' => [], 'edges' => []]);

        // Curriculum stage artifacts.
        $this->seedJson($base . '/curriculum/curriculum.json', [
            'title' => 'Curriculum pending',
            'summary' => 'The curriculum is generated after analysis validates.',
            'learner_profile' => ['assumed_known' => [], 'goal' => 'Understand this repository.'],
            'modules' => [],
        ]);
        $this->seedMarkdown($base . '/curriculum/curriculum.md', 'Curriculum', 'Curriculum generation is pending.');

        // Progress seed. Live progress lives in SQLite; this is the durable seed.
        $this->seedJson($base . '/progress/learner.json', [
            'profile' => ['assumed_known' => [], 'goal' => 'Understand this repository.'],
            'concepts' => [],
            'completed_lessons' => [],
            'understanding_percent' => 0,
        ]);

        return $base;
    }

    private function seedJson(string $path, array $value): void
    {
        if (is_file($path)) {
            return;
        }
        $this->write($path, json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . "\n");
    }

    private function seedMarkdown(string $path, string $title, string $body): void
    {
        if (is_file($path)) {
            return;
        }
        $this->write($path, "# {$title}\n\n{$body}\n");
    }

    private function write(string $path, string $contents): void
    {
        if (file_put_contents($path, $contents, LOCK_EX) === false) {
            throw new \RuntimeException('Unable to write a project artifact.');
        }
    }
}
