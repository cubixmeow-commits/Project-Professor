<?php

declare(strict_types=1);

namespace Professor;

use PDO;

/**
 * The cross-project learner model.
 *
 * Confidence is never treated as objectively known — it is an evolving estimate
 * built from self-rating and completed exercises. Concepts are keyed globally so
 * that understanding gained in one repository is remembered when a later
 * repository demonstrates the same concept. A future curriculum generator can
 * read this to say "you already met this pattern in Project A".
 */
final class LearnerProfile
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /** @return array<string,array<string,mixed>> keyed by concept */
    public function all(): array
    {
        $rows = $this->pdo->query('SELECT * FROM learner_concepts ORDER BY concept')->fetchAll();
        $out = [];
        foreach ($rows as $row) {
            $row['encounters'] = json_decode((string) $row['encounters_json'], true) ?: [];
            $out[(string) $row['concept']] = $row;
        }
        return $out;
    }

    public function get(string $concept): ?array
    {
        $statement = $this->pdo->prepare('SELECT * FROM learner_concepts WHERE concept = :concept');
        $statement->execute(['concept' => $concept]);
        $row = $statement->fetch();
        if ($row === false) {
            return null;
        }
        $row['encounters'] = json_decode((string) $row['encounters_json'], true) ?: [];
        return $row;
    }

    /**
     * Record exposure to a concept in a given project, optionally updating the
     * confidence estimate. Confidence only ever rises here (best evidence so
     * far); a lower self-rating does not erase demonstrated understanding.
     */
    public function record(string $concept, string $name, string $projectSlug, ?int $confidence = null): void
    {
        $existing = $this->get($concept);
        $now = gmdate(DATE_ATOM);
        if ($existing === null) {
            $statement = $this->pdo->prepare(
                'INSERT INTO learner_concepts (concept, name, confidence, encounters_json, last_encountered)
                 VALUES (:concept, :name, :confidence, :encounters, :last)'
            );
            $statement->execute([
                'concept' => $concept,
                'name' => $name,
                'confidence' => max(0, min(5, $confidence ?? 0)),
                'encounters' => json_encode([$projectSlug], JSON_THROW_ON_ERROR),
                'last' => $now,
            ]);
            return;
        }

        $encounters = $existing['encounters'];
        if (!in_array($projectSlug, $encounters, true)) {
            $encounters[] = $projectSlug;
        }
        $newConfidence = (int) $existing['confidence'];
        if ($confidence !== null) {
            $newConfidence = max($newConfidence, min(5, $confidence));
        }
        $statement = $this->pdo->prepare(
            'UPDATE learner_concepts SET name = :name, confidence = :confidence, encounters_json = :encounters, last_encountered = :last WHERE concept = :concept'
        );
        $statement->execute([
            'name' => $name,
            'confidence' => $newConfidence,
            'encounters' => json_encode(array_values($encounters), JSON_THROW_ON_ERROR),
            'last' => $now,
            'concept' => $concept,
        ]);
    }
}
