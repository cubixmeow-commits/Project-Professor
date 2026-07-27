# Architecture

VibeKB is best understood as **one boundary and three commitments**.

## The boundary: Go front-end ↔ PHP core

```
vibekb (Go binary)
  ├─ native:   version · doctor · install · uninstall · migrate
  └─ delegated: status · check · affected · bootstrap · validate · generate
                        │
                 phpcore.Discover()  → finds PHP + tools/vibekb.php
                        │
                 tools/vibekb.php  →  guide/lib/Content.php (the one model loader)
                        │
                  .vibekb/  (durable model)  →  guide/ templates  →  HTML
```

The Go side is a **thin front-end**: `main()` is essentially
`os.Exit(cli.Run(os.Args[1:]))`. `cli.Run` handles native commands directly and,
for anything in its `delegatedCommands` set, calls `phpcore.Discover()` to locate
PHP and the repository, then hands off to `tools/vibekb.php`. That is the whole
architecture in one sentence: **native where it's language-independent, delegated
where it's model-semantic.**

## Commitment 1 — a single source of truth

Model parsing, validation, and HTML generation exist exactly once, in PHP. The
Go binary never re-implements them; it discovers and delegates. This is why the
CLI can be a tiny static binary without risking a second loader that drifts out
of sync.

## Commitment 2 — repository-safe installation

`vibekb install` is fully native and reads its payload from the binary's embedded
filesystem, so a one-line curl install works with no source checkout. It writes
every file atomically (temp file + rename) and integrates with shared,
user-owned files (`AGENTS.md`, `CLAUDE.md`) only through a single versioned
**managed block** that is idempotent (re-install is a no-op), updatable, and
removable. It refuses to overwrite VibeKB's own self-hosted model.

## Commitment 3 — durable, honest knowledge

The `.vibekb/` model is the source of truth. Each functionality record carries a
`verification` state; each diagram carries a JSON topology whose edges must state
a concrete mechanism; the manifest records the exact analyzed source commit and
declares `updates_automatically: false`. The `check`/`validate` tooling detects
structural problems mechanically and is explicit that it cannot judge whether a
change was *understood* correctly.

## Rendering is a view

The guide is a single `index.php` that routes by `?view=` — deployable on shared
hosting and in a subfolder with no rewrite rules. The same renderer, driven by a
static URL strategy, emits a `/docs` snapshot. Replace the renderer and the
accumulated model survives untouched.