<?php

declare(strict_types=1);

namespace Professor;

use PDO;

final class ProjectRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function all(): array
    {
        return $this->pdo->query('SELECT * FROM projects ORDER BY updated_at DESC')->fetchAll();
    }

    public function find(int $id): ?array
    {
        $statement = $this->pdo->prepare('SELECT * FROM projects WHERE id = :id');
        $statement->execute(['id' => $id]);
        $result = $statement->fetch();
        return $result === false ? null : $result;
    }

    public function findBySlug(string $slug): ?array
    {
        $statement = $this->pdo->prepare('SELECT * FROM projects WHERE slug = :slug');
        $statement->execute(['slug' => $slug]);
        $result = $statement->fetch();
        return $result === false ? null : $result;
    }

    public function findByUrl(string $url): ?array
    {
        $statement = $this->pdo->prepare('SELECT * FROM projects WHERE github_url = :url');
        $statement->execute(['url' => $url]);
        $result = $statement->fetch();
        return $result === false ? null : $result;
    }

    public function create(array $metadata, string $artifactPath): int
    {
        $now = gmdate(DATE_ATOM);
        $slug = ArtifactContract::slug($metadata['owner'], $metadata['repository']);
        $statement = $this->pdo->prepare(
            'INSERT INTO projects (owner, repository, slug, github_url, description, default_branch, analyzed_commit,
            primary_language, languages_json, frameworks_json, license_name, repository_size_kb, stars, status, analysis_scope, artifact_path, created_at, updated_at)
            VALUES (:owner, :repository, :slug, :github_url, :description, :default_branch, :analyzed_commit,
            :primary_language, :languages_json, :frameworks_json, :license_name, :repository_size_kb, :stars, :status, :analysis_scope, :artifact_path, :created_at, :updated_at)'
        );
        $statement->execute([
            'owner' => $metadata['owner'],
            'repository' => $metadata['repository'],
            'slug' => $slug,
            'github_url' => $metadata['github_url'],
            'description' => $metadata['description'],
            'default_branch' => $metadata['default_branch'],
            'analyzed_commit' => $metadata['analyzed_commit'],
            'primary_language' => $metadata['primary_language'],
            'languages_json' => json_encode(array_values($metadata['languages'] ?? []), JSON_THROW_ON_ERROR),
            'frameworks_json' => json_encode(array_values($metadata['frameworks'] ?? []), JSON_THROW_ON_ERROR),
            'license_name' => $metadata['license_name'],
            'repository_size_kb' => $metadata['repository_size_kb'],
            'stars' => $metadata['stars'],
            'status' => 'needs_analysis',
            'analysis_scope' => null,
            'artifact_path' => $artifactPath,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $id = (int) $this->pdo->lastInsertId();
        $this->recordEvent($id, 'project.created', 'Repository metadata captured and artifact workspace created.');
        return $id;
    }

    /**
     * Upsert a project row from its durable manifest. This is how agent-committed
     * artifacts become visible to the hosted app: SQLite is an index over the
     * files, never the source of truth for repository understanding.
     */
    public function syncFromManifest(array $manifest, string $artifactPath): int
    {
        $repository = is_array($manifest['repository'] ?? null) ? $manifest['repository'] : [];
        $url = (string) ($repository['url'] ?? '');
        $owner = (string) ($repository['owner'] ?? '');
        $name = (string) ($repository['name'] ?? '');
        if ($url === '' || $owner === '' || $name === '') {
            throw new \RuntimeException('Manifest is missing repository identity.');
        }

        $slug = (string) ($manifest['slug'] ?? ArtifactContract::slug($owner, $name));
        $status = (string) ($manifest['pipeline']['status'] ?? 'needs_analysis');
        $provenance = is_array($manifest['provenance'] ?? null) ? $manifest['provenance'] : [];
        $now = gmdate(DATE_ATOM);

        $fields = [
            'owner' => $owner,
            'repository' => $name,
            'slug' => $slug,
            'github_url' => $url,
            'description' => $repository['description'] ?? null,
            'default_branch' => (string) ($repository['default_branch'] ?? 'main'),
            'analyzed_commit' => (string) ($repository['commit_analyzed'] ?? ''),
            'primary_language' => $repository['primary_language'] ?? null,
            'languages_json' => json_encode(array_values($repository['languages'] ?? []), JSON_THROW_ON_ERROR),
            'frameworks_json' => json_encode(array_values($repository['frameworks'] ?? []), JSON_THROW_ON_ERROR),
            'license_name' => $repository['license'] ?? null,
            'repository_size_kb' => (int) ($repository['size_kb'] ?? 0),
            'stars' => (int) ($repository['stars'] ?? 0),
            'status' => $status,
            'analysis_scope' => $provenance['analysis_scope'] ?? null,
            'artifact_path' => $artifactPath,
            'updated_at' => $now,
        ];

        $existing = $this->findBySlug($slug) ?? $this->findByUrl($url);
        if ($existing === null) {
            $columns = array_keys($fields);
            $placeholders = array_map(static fn (string $c): string => ':' . $c, $columns);
            $sql = 'INSERT INTO projects (' . implode(', ', $columns) . ', created_at) VALUES ('
                . implode(', ', $placeholders) . ', :created_at)';
            $statement = $this->pdo->prepare($sql);
            $statement->execute($fields + ['created_at' => $now]);
            $id = (int) $this->pdo->lastInsertId();
            $this->recordEvent($id, 'project.imported', 'Imported durable artifacts from the repository.');
            return $id;
        }

        $assignments = implode(', ', array_map(static fn (string $c): string => $c . ' = :' . $c, array_keys($fields)));
        $statement = $this->pdo->prepare('UPDATE projects SET ' . $assignments . ' WHERE id = :id');
        $statement->execute($fields + ['id' => $existing['id']]);
        return (int) $existing['id'];
    }

    public function recordEvent(int $projectId, string $type, string $message): void
    {
        $event = $this->pdo->prepare(
            'INSERT INTO project_events (project_id, event_type, message, created_at) VALUES (:project_id, :event_type, :message, :created_at)'
        );
        $event->execute([
            'project_id' => $projectId,
            'event_type' => $type,
            'message' => $message,
            'created_at' => gmdate(DATE_ATOM),
        ]);
    }
}
