<?php

declare(strict_types=1);

namespace Professor;

final class ArtifactBuilder
{
    public function __construct(private readonly string $root = APP_ROOT . '/projects')
    {
    }

    public function create(array $project): string
    {
        $slug = strtolower(preg_replace('/[^a-zA-Z0-9-]+/', '-', $project['owner'] . '-' . $project['repository']) ?? '');
        $base = $this->root . '/' . trim($slug, '-');
        $directories = [
            'source', 'analysis', 'knowledge', 'curriculum/module-01', 'progress', 'site',
        ];

        foreach ($directories as $directory) {
            $path = $base . '/' . $directory;
            if (!is_dir($path) && !mkdir($path, 0775, true) && !is_dir($path)) {
                throw new \RuntimeException('Unable to create the project artifact workspace.');
            }
        }

        $now = gmdate(DATE_ATOM);
        $manifest = [
            'schema_version' => 1,
            'project' => $project,
            'pipeline' => [
                'inventory' => 'ready',
                'system_model' => 'pending',
                'flows' => 'pending',
                'concepts' => 'pending',
                'knowledge_graph' => 'pending',
                'curriculum' => 'pending',
                'first_module' => 'pending',
            ],
            'created_at' => $now,
            'updated_at' => $now,
        ];

        $this->writeJson($base . '/project.json', $manifest);
        $this->write($base . '/source/README.md', "# Repository Snapshot\n\nSource retrieval is pending. The external repository remains read-only.\n");
        $this->write($base . '/analysis/overview.md', "# Overview\n\nRepository analysis is pending.\n");
        $this->write($base . '/analysis/architecture.md', "# Architecture\n\nArchitecture analysis is pending.\n");
        foreach (['components', 'flows', 'dependencies', 'glossary'] as $file) {
            $this->writeJson($base . '/analysis/' . $file . '.json', []);
        }
        $this->write($base . '/analysis/risks.md', "# Risks\n\nRisk analysis is pending.\n");
        foreach (['concepts', 'graph', 'prerequisites'] as $file) {
            $this->writeJson($base . '/knowledge/' . $file . '.json', []);
        }
        $this->write($base . '/curriculum/curriculum.md', "# Curriculum\n\nCurriculum generation is pending.\n");
        $this->write($base . '/curriculum/module-01/README.md', "# Module 1\n\nThe first learning module is pending.\n");
        $this->writeJson($base . '/progress/learner.json', ['understanding_percent' => 0, 'completed_lessons' => []]);
        $this->write($base . '/site/README.md', "# Learning Site\n\nThe generated learning experience is pending.\n");

        return $base;
    }

    private function writeJson(string $path, array $value): void
    {
        $this->write($path, json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . "\n");
    }

    private function write(string $path, string $contents): void
    {
        if (file_put_contents($path, $contents, LOCK_EX) === false) {
            throw new \RuntimeException('Unable to write a project artifact.');
        }
    }
}
