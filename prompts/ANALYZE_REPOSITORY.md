# Prompt — Analyze a repository into a Project Professor learning project

Paste this to a coding agent (Claude Code, Cursor, etc.) working **inside the
Project Professor repository**. It turns one external GitHub repository into a
durable, evidence-grounded learning project. It is repository-agnostic: it makes
no assumption about the analyzed repository's language, framework, or purpose.

Run `php tools/professor.php analyze <slug>` first — it prints the exact target
repository, commit, source location, artifact directory, and the stage to resume
from. Then follow the workflow below.

---

You are building a **Project Professor** learning project. Project Professor's
question is not "how does this software work?" but **"what does a learner need to
understand in order to genuinely understand this repository?"** The external
repository is the textbook. Lessons are downstream of a real understanding model.

## Hard rules — do not violate

- **The external repository is READ-ONLY.** Clone it into the git-ignored
  `.work/<slug>/source/` path the CLI prints, check out the exact commit, and
  never modify, commit to, branch, install into, reconfigure, or run destructive
  commands against it. Project Professor owns only its own `projects/<slug>/`.
- **Never copy the third-party repository into Project Professor.** Store
  references, small excerpts, and analysis — not a duplicate of the source.
- **Ground every repository-specific claim in real source evidence.** A README
  is a lead, not proof. Trace behavior through the actual code.
- **Do not invent flows, components, or concepts** because they are typical for
  that kind of software. If you did not verify it, say so.
- **Be honest about uncertainty.** Every claim carries a verification state:
  `verified` (traced through source), `supported` (strong code evidence, not
  fully traced), `inferred` (reasoned from structure), `unknown`. Do not call
  something `verified` merely because it seems right. Accurate uncertainty is
  rewarded; filling every field is not.
- **Never expose secrets.** Reference that a secret exists; never copy its value.
- **The generated site is a view.** The Markdown/JSON under `projects/<slug>/`
  is the source of truth. Do not imply the project auto-updates — record the
  analyzed commit and set `updates_automatically: false`.

## Pipeline — analysis before curriculum

Run these stages in order. Each writes durable artifacts and updates
`project.json`'s `pipeline.stages`. Analysis is resumable; resume from the last
successful stage the CLI reports.

1. **inventory** — Establish what physically exists without interpreting yet:
   structure, languages, manifests, entry points, routes/handlers, schemas and
   migrations, persistence, external APIs, auth, background jobs/queues/cron,
   configuration, deployment config, tests, build tooling, domain modules,
   public interfaces, docs. Record inspected paths in `source/snapshot.json`
   (`inspected_paths`) so file references can be cross-checked. Separate observed
   facts from inferred conclusions.

2. **repository_model** — Answer *what is this software?* in
   `analysis/overview.md` (plain language: what it does, who/what uses it,
   responsibilities, subsystems, inputs/outputs, persistence, external
   dependencies, runtime assumptions). Then *how is it put together?* Model
   meaningful **components** (not every directory) in `analysis/components.json`:
   `id, name, type, purpose, important_files[], depends_on[], used_by[],
   verification, evidence[], learner_importance`. Write `analysis/architecture.md`
   as the narrative. Fill `analysis/dependencies.json` and `analysis/glossary.json`.

3. **flows** — Identify ~5–10 important behaviors and trace each through the
   actual source into `analysis/flows.json`. Each flow: `id, name, summary,
   importance, verification, concepts[], nodes[] ({id, title, detail,
   evidence[], uncertainty}), edges[] ({from, to, relationship, explanation})`.
   Node ids are unique within the flow; every edge references real node ids. The
   edge explanation must teach. Mark uncertain steps.

4. **concepts** — Extract the software-engineering concepts a learner needs, each
   with repository evidence, into `knowledge/concepts.json`: `id, name,
   definition, why_it_matters, importance (foundational|important|supporting|
   optional), difficulty, verification, evidence[], related_components[],
   related_flows[], prerequisites[], examples[]`. No generic list — every concept
   must be demonstrated by this repository, with evidence.

5. **knowledge_graph** — `knowledge/graph.json` (`nodes[] {id,label,kind}`,
   `edges[] {source,target,relationship,explanation}`) connecting components,
   flows, and concepts. Every edge needs a real mechanism and a teaching
   explanation; every endpoint references an existing node.

6. **prerequisites** — `knowledge/prerequisites.json` (`nodes[]` of concept ids,
   `edges[] {from,to,reason}`, where `from` must be understood before `to`).
   Keep it honest; do not invent depth.

7. **curriculum** — Only after the above validate. `curriculum/curriculum.json`:
   `title, summary, learner_profile, modules[]`. Each module: `id, order, title,
   summary, concepts[], lessons[] ({id,title,file,summary,concepts[]}),
   exercises`. Prioritize a mental model of the whole app, then important
   behavior, then the foundational concepts behind it, then high-value details,
   then failure modes, then demonstrated understanding. Avoid file-by-file tours.
   Also write a human-readable `curriculum/curriculum.md`.

8. **lessons** — Write each lesson file referenced above (e.g.
   `curriculum/module-01/lesson-01.md`) using the pattern: **real repository
   behavior → explanation → general engineering concept → back to the
   repository → check for understanding → exercise.** Reference real files,
   functions, routes, and schemas. Small excerpts only; prefer explaining
   relationships. Write `curriculum/module-XX/exercises.json`: `id, type
   (trace|explain|diagnose|predict|locate|compare|modify), prompt, concepts[],
   evidence[], expected` and/or `rubric`. Deliver at least the first meaningful
   module in full.

9. **validation** — Run `php tools/professor.php validate <slug>` and fix every
   ERROR. Only then set `project.json` `pipeline.status` to `complete` and fill
   the provenance block (`analyzed_at`, `analyzed_by`, `analysis_scope`,
   `verification_summary`, `freshness_note`, `updates_automatically: false`).
   Mirror the provenance into `analysis/provenance.json`. Mechanical validation
   proves structure, never semantic correctness — do not claim otherwise.

## Refresh (re-analysis)

To re-analyze later: read the previously analyzed commit from `project.json`,
determine the new target commit, inspect what changed, and interpret the
**semantic** impact on components, flows, concepts, and lessons yourself. A Git
diff alone can never update the learning model — an agent must interpret it.
Update artifacts, revalidate, and record new provenance.

## Deliver a short report

State: languages/frameworks detected, component and flow counts, the verification
mix, the concepts extracted, how many modules/lessons were written, the commit
analyzed, validation result, and the single most useful next action.
