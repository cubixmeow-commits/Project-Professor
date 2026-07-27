<?php

declare(strict_types=1);

namespace Professor;

use PDO;

/**
 * The resumable analysis state machine.
 *
 * Analysis of a real repository does not finish in one agent session. This
 * table records where a job is, the last stage that succeeded, and any error,
 * so a later session can pick up exactly where the previous one stopped.
 */
final class AnalysisJobRepository
{
    public const STATUSES = [
        'queued', 'ingesting', 'inventory', 'modeling', 'flows', 'concepts',
        'graph', 'curriculum', 'lessons', 'validating', 'complete', 'failed',
    ];

    public function __construct(private readonly PDO $pdo)
    {
    }

    public function forProject(int $projectId): ?array
    {
        $statement = $this->pdo->prepare('SELECT * FROM analysis_jobs WHERE project_id = :id');
        $statement->execute(['id' => $projectId]);
        $result = $statement->fetch();
        return $result === false ? null : $result;
    }

    public function ensure(int $projectId, string $targetCommit): array
    {
        $existing = $this->forProject($projectId);
        if ($existing !== null) {
            return $existing;
        }
        $now = gmdate(DATE_ATOM);
        $statement = $this->pdo->prepare(
            'INSERT INTO analysis_jobs (project_id, status, current_stage, target_commit, created_at, updated_at)
             VALUES (:project_id, :status, :current_stage, :target_commit, :created_at, :updated_at)'
        );
        $statement->execute([
            'project_id' => $projectId,
            'status' => 'queued',
            'current_stage' => 'queued',
            'target_commit' => $targetCommit,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        return $this->forProject($projectId) ?? [];
    }

    public function advance(int $projectId, string $status, ?string $currentStage = null): void
    {
        if (!in_array($status, self::STATUSES, true)) {
            throw new \InvalidArgumentException("Unknown analysis status: {$status}");
        }
        $now = gmdate(DATE_ATOM);
        $lastSuccessful = in_array($status, ['complete', 'failed'], true) ? null : $status;
        $statement = $this->pdo->prepare(
            'UPDATE analysis_jobs
             SET status = :status,
                 current_stage = :current_stage,
                 last_successful_stage = COALESCE(:last_successful, last_successful_stage),
                 error = CASE WHEN :status2 = \'failed\' THEN error ELSE NULL END,
                 updated_at = :updated_at
             WHERE project_id = :project_id'
        );
        $statement->execute([
            'status' => $status,
            'status2' => $status,
            'current_stage' => $currentStage ?? $status,
            'last_successful' => $lastSuccessful,
            'updated_at' => $now,
            'project_id' => $projectId,
        ]);
    }

    public function fail(int $projectId, string $error): void
    {
        $statement = $this->pdo->prepare(
            'UPDATE analysis_jobs SET status = :status, error = :error, updated_at = :updated_at WHERE project_id = :project_id'
        );
        $statement->execute([
            'status' => 'failed',
            'error' => $error,
            'updated_at' => gmdate(DATE_ATOM),
            'project_id' => $projectId,
        ]);
    }
}
