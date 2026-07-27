# Installing without breaking the repository

## The real behavior

`vibekb install` must be safe to run on a real project. Two mechanisms make that
true.

**Atomic writes.** `internal/installer/apply.go`'s `writeFileAtomic` writes to
`dst + ".vibekb-tmp"` and then `os.Rename`s it into place. A rename is atomic on
a POSIX filesystem, so any reader sees either the old file or the complete new
one — never a half-written model file.

**The managed block.** `internal/installer/block.go` integrates with shared,
user-owned files only inside a single marked region:

```
<!-- VIBEKB:START v1 -->
…managed body…
<!-- VIBEKB:END -->
```

Everything outside the markers is preserved byte-for-byte. A content hash decides
whether an apply is an insert, an update, or a **noop** — so re-running install
changes nothing when the body is identical, and uninstall removes just the block.

## The general concepts

- **Atomic file writes** — never expose a partial file.
- **Idempotent integration** — the same operation can run repeatedly with no new
  effect, and is cleanly reversible.

## Back to VibeKB

Together these make installation *repository-safe*: interruptible without
corruption, repeatable without duplication, removable without residue. That is
the property that lets a developer trust a tool that edits their files.

## Check your understanding

- Why is `os.Rename` safer than writing directly to the destination?
- After three `vibekb install` runs, how many managed blocks are in `AGENTS.md`?