<?php

declare(strict_types=1);

namespace Professor;

/**
 * The durable artifact contract for a learning project.
 *
 * The generated website is a view; these Markdown/JSON files are the source of
 * truth. This class is the single place that names the required artifacts, the
 * pipeline stages, and the vocabulary shared by the builder, the reader, the
 * validator, and the agent workflow, so they can never drift apart.
 */
final class ArtifactContract
{
    public const SCHEMA_VERSION = 2;

    /** Ordered analysis pipeline stages. Analysis is resumable per stage. */
    public const STAGES = [
        'inventory',
        'repository_model',
        'flows',
        'concepts',
        'knowledge_graph',
        'prerequisites',
        'curriculum',
        'lessons',
        'validation',
    ];

    /** Verification states, honest about how a claim was established. */
    public const VERIFICATION_STATES = ['verified', 'supported', 'inferred', 'unknown'];

    /** Importance levels used for concepts and components. */
    public const IMPORTANCE = ['foundational', 'important', 'supporting', 'optional'];

    /** Exercise kinds Project Professor can render. */
    public const EXERCISE_TYPES = ['trace', 'explain', 'diagnose', 'predict', 'locate', 'compare', 'modify'];

    /**
     * JSON artifacts every project must contain, mapped to the empty seed value
     * the builder writes and the validator expects to remain parseable.
     */
    public const JSON_ARTIFACTS = [
        'analysis/components.json',
        'analysis/flows.json',
        'analysis/dependencies.json',
        'analysis/glossary.json',
        'analysis/provenance.json',
        'knowledge/concepts.json',
        'knowledge/graph.json',
        'knowledge/prerequisites.json',
        'curriculum/curriculum.json',
        'progress/learner.json',
    ];

    /** Markdown artifacts every project must contain. */
    public const MARKDOWN_ARTIFACTS = [
        'analysis/overview.md',
        'analysis/architecture.md',
        'analysis/risks.md',
        'curriculum/curriculum.md',
    ];

    public static function slug(string $owner, string $repository): string
    {
        $slug = preg_replace('/[^a-z0-9]+/', '-', strtolower($owner . '-' . $repository)) ?? '';
        return trim($slug, '-');
    }

    public static function freshnessNote(string $commit, string $analyzedAt): string
    {
        $short = substr($commit, 0, 12);
        $date = substr($analyzedAt, 0, 10);
        return sprintf(
            'This learning project describes commit %s analyzed on %s. The source repository may have changed since this analysis; re-analyze to reflect later changes.',
            $short,
            $date
        );
    }
}
