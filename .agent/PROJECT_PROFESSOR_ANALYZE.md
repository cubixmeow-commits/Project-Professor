# Agent entry point — Project Professor analysis

This is the durable pointer a coding agent looks for. The full, authoritative
instructions live in [`prompts/ANALYZE_REPOSITORY.md`](../prompts/ANALYZE_REPOSITORY.md).

## To analyze a repository

1. Add the repository through the web app (or confirm it exists):
   its status becomes `needs_analysis` and a `projects/<slug>/` workspace is
   seeded.
2. Get the project-specific brief:
   ```
   php tools/professor.php analyze <slug>
   ```
   This prints the target repository, exact commit, where to clone the
   read-only source (`.work/<slug>/source/`, git-ignored), where artifacts go
   (`projects/<slug>/`), and which pipeline stage to resume from.
3. Follow the workflow in `prompts/ANALYZE_REPOSITORY.md` stage by stage.
4. Validate before finishing:
   ```
   php tools/professor.php validate <slug>
   ```
   Fix every ERROR. Only then set `pipeline.status` to `complete`.
5. Commit the generated artifacts under `projects/<slug>/` and push. After
   deployment the hosted app imports them automatically (SQLite is an index over
   the committed artifacts).

## Boundaries

- The external repository is **read-only**. Never modify, commit to, or install
  into it.
- Project Professor owns only its own `projects/<slug>/` artifacts.
- The hosted PHP application never runs analysis — coding agents do. The app only
  displays the durable artifacts.
