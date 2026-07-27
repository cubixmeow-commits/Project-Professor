<?php

declare(strict_types=1);

namespace Professor;

/**
 * Read-only accessor over a single project's durable artifacts.
 *
 * The web application renders from here; it never trusts SQLite for repository
 * understanding. Every getter tolerates a missing or malformed file by
 * returning an empty structure, so a half-generated project degrades gracefully
 * instead of crashing a page.
 */
final class ProjectArtifacts
{
    public function __construct(private readonly string $base)
    {
    }

    public static function fromSlug(string $slug, ?string $root = null): self
    {
        $root ??= APP_ROOT . '/projects';
        return new self($root . '/' . $slug);
    }

    public function base(): string
    {
        return $this->base;
    }

    public function exists(): bool
    {
        return is_file($this->base . '/project.json');
    }

    public function manifest(): array
    {
        return $this->json('project.json');
    }

    public function provenance(): array
    {
        $manifest = $this->manifest();
        if (isset($manifest['provenance']) && is_array($manifest['provenance'])) {
            return $manifest['provenance'];
        }
        return $this->json('analysis/provenance.json');
    }

    public function repository(): array
    {
        $manifest = $this->manifest();
        return is_array($manifest['repository'] ?? null) ? $manifest['repository'] : [];
    }

    public function pipeline(): array
    {
        $manifest = $this->manifest();
        return is_array($manifest['pipeline'] ?? null) ? $manifest['pipeline'] : [];
    }

    public function status(): string
    {
        return (string) ($this->pipeline()['status'] ?? 'needs_analysis');
    }

    public function overviewMarkdown(): string
    {
        return $this->markdown('analysis/overview.md');
    }

    public function architectureMarkdown(): string
    {
        return $this->markdown('analysis/architecture.md');
    }

    public function risksMarkdown(): string
    {
        return $this->markdown('analysis/risks.md');
    }

    public function curriculumMarkdown(): string
    {
        return $this->markdown('curriculum/curriculum.md');
    }

    /** @return array<int,array<string,mixed>> */
    public function components(): array
    {
        return $this->list('analysis/components.json');
    }

    /** @return array<int,array<string,mixed>> */
    public function flows(): array
    {
        return $this->list('analysis/flows.json');
    }

    public function flow(string $id): ?array
    {
        foreach ($this->flows() as $flow) {
            if (($flow['id'] ?? null) === $id) {
                return $flow;
            }
        }
        return null;
    }

    /** @return array<int,array<string,mixed>> */
    public function concepts(): array
    {
        return $this->list('knowledge/concepts.json');
    }

    public function concept(string $id): ?array
    {
        foreach ($this->concepts() as $concept) {
            if (($concept['id'] ?? null) === $id) {
                return $concept;
            }
        }
        return null;
    }

    public function graph(): array
    {
        $graph = $this->json('knowledge/graph.json');
        return [
            'nodes' => is_array($graph['nodes'] ?? null) ? $graph['nodes'] : [],
            'edges' => is_array($graph['edges'] ?? null) ? $graph['edges'] : [],
        ];
    }

    public function prerequisites(): array
    {
        $prereq = $this->json('knowledge/prerequisites.json');
        return [
            'nodes' => is_array($prereq['nodes'] ?? null) ? $prereq['nodes'] : [],
            'edges' => is_array($prereq['edges'] ?? null) ? $prereq['edges'] : [],
        ];
    }

    public function dependencies(): array
    {
        return $this->json('analysis/dependencies.json');
    }

    /** @return array<int,array<string,mixed>> */
    public function glossary(): array
    {
        return $this->list('analysis/glossary.json');
    }

    public function curriculum(): array
    {
        return $this->json('curriculum/curriculum.json');
    }

    /** @return array<int,array<string,mixed>> */
    public function modules(): array
    {
        $curriculum = $this->curriculum();
        $modules = is_array($curriculum['modules'] ?? null) ? $curriculum['modules'] : [];
        usort($modules, static fn (array $a, array $b): int => ($a['order'] ?? 0) <=> ($b['order'] ?? 0));
        return $modules;
    }

    public function module(string $id): ?array
    {
        foreach ($this->modules() as $module) {
            if (($module['id'] ?? null) === $id) {
                return $module;
            }
        }
        return null;
    }

    /** Locate a lesson and its owning module by lesson id. */
    public function findLesson(string $lessonId): ?array
    {
        foreach ($this->modules() as $module) {
            foreach ($module['lessons'] ?? [] as $lesson) {
                if (($lesson['id'] ?? null) === $lessonId) {
                    return ['module' => $module, 'lesson' => $lesson];
                }
            }
        }
        return null;
    }

    public function lessonMarkdown(array $module, array $lesson): string
    {
        $file = (string) ($lesson['file'] ?? '');
        if ($file === '') {
            return '';
        }
        return $this->markdown('curriculum/' . ltrim($file, '/'));
    }

    /** @return array<int,array<string,mixed>> */
    public function exercises(array $module): array
    {
        $file = (string) ($module['exercises'] ?? '');
        if ($file === '') {
            return [];
        }
        return $this->list('curriculum/' . ltrim($file, '/'));
    }

    public function fileExistsInSource(string $relativePath): ?bool
    {
        // Only answerable when a local source snapshot lists inspected paths.
        $snapshot = $this->json('source/snapshot.json');
        $paths = $snapshot['inspected_paths'] ?? null;
        if (!is_array($paths) || $paths === []) {
            return null; // not locally verifiable
        }
        return in_array($relativePath, $paths, true);
    }

    private function json(string $relative): array
    {
        $path = $this->base . '/' . $relative;
        if (!is_file($path)) {
            return [];
        }
        $decoded = json_decode((string) file_get_contents($path), true);
        return is_array($decoded) ? $decoded : [];
    }

    /** @return array<int,array<string,mixed>> */
    private function list(string $relative): array
    {
        $data = $this->json($relative);
        return array_values(array_filter($data, 'is_array'));
    }

    private function markdown(string $relative): string
    {
        $path = $this->base . '/' . $relative;
        return is_file($path) ? (string) file_get_contents($path) : '';
    }
}
