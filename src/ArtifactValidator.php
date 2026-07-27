<?php

declare(strict_types=1);

namespace Professor;

/**
 * Mechanical validation of a project's durable artifacts.
 *
 * This proves structure, not understanding. It can tell you that a graph edge
 * points at a node that does not exist, that a concept has no evidence, or that
 * a lesson references an unknown concept. It CANNOT tell you whether the agent
 * understood the software — that is semantic correctness, which no mechanical
 * check can establish. Errors block a project from being marked "complete";
 * warnings are surfaced but do not block.
 */
final class ArtifactValidator
{
    /** @var array<int,string> */
    private array $errors = [];

    /** @var array<int,string> */
    private array $warnings = [];

    public function __construct(private readonly string $base)
    {
    }

    /**
     * @return array{ok:bool,errors:array<int,string>,warnings:array<int,string>}
     */
    public function validate(): array
    {
        $this->errors = [];
        $this->warnings = [];

        if (!is_file($this->base . '/project.json')) {
            $this->errors[] = 'project.json is missing; this is not a valid project workspace.';
            return $this->result();
        }

        $manifest = $this->parse('project.json');
        $status = (string) ($manifest['pipeline']['status'] ?? 'needs_analysis');
        $claimsComplete = $status === 'complete';

        $this->checkRequiredArtifactsExistAndParse();
        $this->checkProvenance($manifest);
        $ids = $this->checkUniqueIds();
        $this->checkFlows();
        $this->checkGraph($ids['concepts']);
        $this->checkPrerequisites($ids['concepts']);
        $this->checkConceptEvidence();
        $this->checkCurriculum($ids['concepts']);
        $this->checkSourceReferences();

        if ($claimsComplete) {
            $this->checkCompleteness();
        }

        return $this->result();
    }

    private function checkRequiredArtifactsExistAndParse(): void
    {
        foreach (ArtifactContract::MARKDOWN_ARTIFACTS as $relative) {
            if (!is_file($this->base . '/' . $relative)) {
                $this->errors[] = "Required artifact missing: {$relative}";
            }
        }
        foreach (ArtifactContract::JSON_ARTIFACTS as $relative) {
            $path = $this->base . '/' . $relative;
            if (!is_file($path)) {
                $this->errors[] = "Required artifact missing: {$relative}";
                continue;
            }
            if (json_decode((string) file_get_contents($path), true) === null
                && trim((string) file_get_contents($path)) !== 'null') {
                $this->errors[] = "Invalid JSON: {$relative}";
            }
        }
    }

    private function checkProvenance(array $manifest): void
    {
        $provenance = is_array($manifest['provenance'] ?? null) ? $manifest['provenance'] : [];
        $commit = (string) ($provenance['commit_analyzed'] ?? ($manifest['repository']['commit_analyzed'] ?? ''));
        if (($provenance['source_repository'] ?? '') === '') {
            $this->errors[] = 'Provenance is missing source_repository.';
        }
        if ($commit === '') {
            $this->errors[] = 'Provenance is missing the analyzed commit SHA.';
        } elseif (!preg_match('/^[0-9a-f]{7,40}$/i', $commit)) {
            $this->warnings[] = "Analyzed commit '{$commit}' does not look like a Git SHA.";
        }
        if (($provenance['freshness_note'] ?? '') === '') {
            $this->warnings[] = 'Provenance has no freshness note; learners should always see one.';
        }
    }

    /**
     * @return array{components:array<int,string>,flows:array<int,string>,concepts:array<int,string>}
     */
    private function checkUniqueIds(): array
    {
        return [
            'components' => $this->uniqueIds('analysis/components.json', 'component'),
            'flows' => $this->uniqueIds('analysis/flows.json', 'flow'),
            'concepts' => $this->uniqueIds('knowledge/concepts.json', 'concept'),
        ];
    }

    /** @return array<int,string> the collected valid ids */
    private function uniqueIds(string $relative, string $label): array
    {
        $items = $this->parseList($relative);
        $seen = [];
        $ids = [];
        foreach ($items as $i => $item) {
            $id = (string) ($item['id'] ?? '');
            if ($id === '') {
                $this->errors[] = "A {$label} at index {$i} in {$relative} has no id.";
                continue;
            }
            if (isset($seen[$id])) {
                $this->errors[] = "Duplicate {$label} id '{$id}' in {$relative}.";
                continue;
            }
            $seen[$id] = true;
            $ids[] = $id;
        }
        return $ids;
    }

    private function checkFlows(): void
    {
        foreach ($this->parseList('analysis/flows.json') as $flow) {
            $flowId = (string) ($flow['id'] ?? '?');
            $nodeIds = [];
            foreach ($flow['nodes'] ?? [] as $node) {
                $nid = (string) ($node['id'] ?? '');
                if ($nid === '') {
                    $this->errors[] = "Flow '{$flowId}' has a node without an id.";
                    continue;
                }
                if (isset($nodeIds[$nid])) {
                    $this->errors[] = "Flow '{$flowId}' has duplicate node id '{$nid}'.";
                }
                $nodeIds[$nid] = true;
            }
            foreach ($flow['edges'] ?? [] as $edge) {
                foreach (['from', 'to'] as $end) {
                    $ref = (string) ($edge[$end] ?? '');
                    if ($ref !== '' && !isset($nodeIds[$ref])) {
                        $this->errors[] = "Flow '{$flowId}' edge references unknown node '{$ref}'.";
                    }
                }
            }
        }
    }

    /** @param array<int,string> $conceptIds */
    private function checkGraph(array $conceptIds): void
    {
        $graph = $this->parse('knowledge/graph.json');
        $nodeIds = [];
        foreach ($graph['nodes'] ?? [] as $node) {
            $nid = (string) ($node['id'] ?? '');
            if ($nid === '') {
                $this->errors[] = 'Knowledge graph has a node without an id.';
                continue;
            }
            $nodeIds[$nid] = true;
        }
        foreach ($graph['edges'] ?? [] as $edge) {
            foreach (['source', 'target'] as $end) {
                $ref = (string) ($edge[$end] ?? '');
                if ($ref !== '' && !isset($nodeIds[$ref])) {
                    $this->errors[] = "Knowledge graph edge references unknown node '{$ref}'.";
                }
            }
            if (($edge['relationship'] ?? '') === '') {
                $this->warnings[] = 'A knowledge graph edge has no relationship label.';
            }
            if (($edge['explanation'] ?? '') === '') {
                $this->warnings[] = 'A knowledge graph edge has no explanation; edges should teach.';
            }
        }
    }

    /** @param array<int,string> $conceptIds */
    private function checkPrerequisites(array $conceptIds): void
    {
        $prereq = $this->parse('knowledge/prerequisites.json');
        $known = array_fill_keys($conceptIds, true);
        foreach ($prereq['edges'] ?? [] as $edge) {
            foreach (['from', 'to'] as $end) {
                $ref = (string) ($edge[$end] ?? '');
                if ($ref !== '' && $conceptIds !== [] && !isset($known[$ref])) {
                    $this->errors[] = "Prerequisite edge references unknown concept '{$ref}'.";
                }
            }
        }
    }

    private function checkConceptEvidence(): void
    {
        foreach ($this->parseList('knowledge/concepts.json') as $concept) {
            $id = (string) ($concept['id'] ?? '?');
            $evidence = $concept['evidence'] ?? [];
            if (!is_array($evidence) || $evidence === []) {
                $this->errors[] = "Concept '{$id}' has no repository evidence.";
            }
        }
    }

    /** @param array<int,string> $conceptIds */
    private function checkCurriculum(array $conceptIds): void
    {
        $curriculum = $this->parse('curriculum/curriculum.json');
        $known = array_fill_keys($conceptIds, true);
        foreach ($curriculum['modules'] ?? [] as $module) {
            $moduleId = (string) ($module['id'] ?? '?');
            foreach ($module['lessons'] ?? [] as $lesson) {
                $file = (string) ($lesson['file'] ?? '');
                if ($file !== '' && !is_file($this->base . '/curriculum/' . ltrim($file, '/'))) {
                    $this->errors[] = "Lesson file missing: curriculum/{$file} (module {$moduleId}).";
                }
                foreach ($lesson['concepts'] ?? [] as $conceptRef) {
                    if ($conceptIds !== [] && !isset($known[(string) $conceptRef])) {
                        $this->errors[] = "Lesson '{$lesson['id']}' references unknown concept '{$conceptRef}'.";
                    }
                }
            }
            $exFile = (string) ($module['exercises'] ?? '');
            if ($exFile !== '' && !is_file($this->base . '/curriculum/' . ltrim($exFile, '/'))) {
                $this->errors[] = "Exercises file missing: curriculum/{$exFile} (module {$moduleId}).";
            }
        }
    }

    private function checkSourceReferences(): void
    {
        $artifacts = new ProjectArtifacts($this->base);
        // Only meaningful when the source snapshot enumerates inspected paths.
        $checked = 0;
        foreach ($artifacts->components() as $component) {
            foreach ($component['important_files'] ?? [] as $file) {
                $inSource = $artifacts->fileExistsInSource((string) $file);
                if ($inSource === false) {
                    $this->warnings[] = "Component '{$component['id']}' references file not in source snapshot: {$file}";
                }
                $checked += $inSource === null ? 0 : 1;
            }
        }
        if ($checked === 0) {
            // No local snapshot to check against — honest boundary, not an error.
            $this->warnings[] = 'No local source snapshot with inspected paths; file references were not cross-checked.';
        }
    }

    private function checkCompleteness(): void
    {
        $artifacts = new ProjectArtifacts($this->base);
        if (trim(strip_tags($artifacts->overviewMarkdown())) === '' || str_contains($artifacts->overviewMarkdown(), 'pending analysis')) {
            $this->errors[] = 'Project is marked complete but the overview is empty or still a placeholder.';
        }
        if ($artifacts->components() === []) {
            $this->errors[] = 'Project is marked complete but has no components.';
        }
        if ($artifacts->flows() === []) {
            $this->errors[] = 'Project is marked complete but has no flows.';
        }
        if ($artifacts->concepts() === []) {
            $this->errors[] = 'Project is marked complete but has no concepts.';
        }
        if ($artifacts->modules() === []) {
            $this->errors[] = 'Project is marked complete but has no curriculum modules.';
        }
    }

    private function parse(string $relative): array
    {
        $path = $this->base . '/' . $relative;
        if (!is_file($path)) {
            return [];
        }
        $decoded = json_decode((string) file_get_contents($path), true);
        return is_array($decoded) ? $decoded : [];
    }

    /** @return array<int,array<string,mixed>> */
    private function parseList(string $relative): array
    {
        return array_values(array_filter($this->parse($relative), 'is_array'));
    }

    private function result(): array
    {
        return [
            'ok' => $this->errors === [],
            'errors' => $this->errors,
            'warnings' => $this->warnings,
        ];
    }
}
