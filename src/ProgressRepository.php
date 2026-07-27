<?php

declare(strict_types=1);

namespace Professor;

use PDO;

/**
 * Per-project lesson completion and self-assessment.
 *
 * Completion is application state, so it lives in SQLite rather than in the
 * durable artifacts (which describe the repository, not one learner's journey).
 * Understanding percentage is derived from completed lessons against the
 * curriculum's total, never stored as an opinion.
 */
final class ProgressRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /** @return array<string,array<string,mixed>> keyed by lesson_id */
    public function forProject(int $projectId): array
    {
        $statement = $this->pdo->prepare('SELECT * FROM lesson_progress WHERE project_id = :id');
        $statement->execute(['id' => $projectId]);
        $out = [];
        foreach ($statement->fetchAll() as $row) {
            $out[(string) $row['lesson_id']] = $row;
        }
        return $out;
    }

    public function isComplete(int $projectId, string $lessonId): bool
    {
        $statement = $this->pdo->prepare('SELECT 1 FROM lesson_progress WHERE project_id = :id AND lesson_id = :lesson');
        $statement->execute(['id' => $projectId, 'lesson' => $lessonId]);
        return $statement->fetchColumn() !== false;
    }

    public function complete(int $projectId, string $moduleId, string $lessonId, ?int $selfRating = null): void
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO lesson_progress (project_id, module_id, lesson_id, self_rating, completed_at)
             VALUES (:project_id, :module_id, :lesson_id, :self_rating, :completed_at)
             ON CONFLICT (project_id, lesson_id)
             DO UPDATE SET self_rating = excluded.self_rating, completed_at = excluded.completed_at'
        );
        $statement->execute([
            'project_id' => $projectId,
            'module_id' => $moduleId,
            'lesson_id' => $lessonId,
            'self_rating' => $selfRating,
            'completed_at' => gmdate(DATE_ATOM),
        ]);
    }

    public function completedCount(int $projectId): int
    {
        $statement = $this->pdo->prepare('SELECT COUNT(*) FROM lesson_progress WHERE project_id = :id');
        $statement->execute(['id' => $projectId]);
        return (int) $statement->fetchColumn();
    }

    /** Understanding percent derived from completed lessons vs. total lessons. */
    public function understandingPercent(int $projectId, int $totalLessons): int
    {
        if ($totalLessons <= 0) {
            return 0;
        }
        $completed = min($this->completedCount($projectId), $totalLessons);
        return (int) round(($completed / $totalLessons) * 100);
    }
}
