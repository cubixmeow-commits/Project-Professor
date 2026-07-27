# Risks & failure modes

These are learning-oriented risks drawn from the architecture — the places a
newcomer is most likely to be surprised or to break something.

- **PHP not on PATH.** Every model-semantic command delegates to PHP. If PHP 8.2+
  is missing, `vibekb check`/`validate`/`generate` cannot run; the CLI reports
  this rather than guessing. *Evidence: `internal/cli/cli.go` (reportMissingPHP),
  `internal/phpcore/phpcore.go`.*
- **Mistaking the site for the source of truth.** The guide and `/docs` are
  views. Editing generated HTML changes nothing durable — the `.vibekb/` model
  must change. *Evidence: `guide/index.php`, `SCHEMA.md`.*
- **Assuming the model auto-updates.** A model/snapshot describes one analyzed
  commit. Later source changes are invisible until VibeKB is re-run and
  regenerated. *Evidence: `guide/lib/Provenance.php`, manifest
  `updates_automatically: false`.*
- **Editing outside the managed block.** VibeKB only owns the marked block inside
  shared files. Hand-editing near the markers, or duplicating the block, can
  cause an update or uninstall to behave unexpectedly. *Evidence:
  `internal/installer/block.go`.*
- **Trusting a `verified` label as semantic proof.** Mechanical validation proves
  references resolve and ids are unique; it cannot prove the author understood the
  code. Treat `inferred`/`unknown` claims with caution. *Evidence:
  `tools/vibekb.php` honesty boundary, `tools/validate.php`.*

> This risk list is itself analysis, not a guarantee. Some items (static
> generation details, full template payload) are `supported`/`inferred`, not
> line-traced.