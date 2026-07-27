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
        $slug = strtolower($metadata['owner'] . '-' . $metadata['repository']);
        $statement = $this->pdo->prepare(
            'INSERT INTO projects (owner, repository, slug, github_url, description, default_branch, analyzed_commit,
            primary_language, languages_json, license_name, repository_size_kb, stars, status, artifact_path, created_at, updated_at)
            VALUES (:owner, :repository, :slug, :github_url, :description, :default_branch, :analyzed_commit,
            :primary_language, :languages_json, :license_name, :repository_size_kb, :stars, :status, :artifact_path, :created_at, :updated_at)'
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
            'languages_json' => json_encode($metadata['languages'], JSON_THROW_ON_ERROR),
            'license_name' => $metadata['license_name'],
            'repository_size_kb' => $metadata['repository_size_kb'],
            'stars' => $metadata['stars'],
            'status' => 'ready',
            'artifact_path' => $artifactPath,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $id = (int) $this->pdo->lastInsertId();
        $event = $this->pdo->prepare(
            'INSERT INTO project_events (project_id, event_type, message, created_at) VALUES (:project_id, :event_type, :message, :created_at)'
        );
        $event->execute([
            'project_id' => $id,
            'event_type' => 'project.created',
            'message' => 'Repository metadata captured and artifact workspace created.',
            'created_at' => $now,
        ]);
        return $id;
    }
}
