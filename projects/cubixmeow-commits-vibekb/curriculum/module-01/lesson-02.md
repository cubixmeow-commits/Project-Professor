# Follow an install through the code

The clearest way to understand a tool is to follow one important action all the
way through. Let's follow `vibekb install`.

## The real behavior

`vibekb install [target]` scaffolds a `.vibekb/` model into a repository —
**without running PHP at all**. Read the package doc at the top of
`internal/installer/installer.go`: it "reads its payload and starter definition
from the binary's embedded filesystem, so no PHP process is launched and the
source repository need not exist afterward."

## Step by step (from `installer.Run`)

1. **Load the embedded manifest.** `loadManifest()` reads `template/manifest.json`
   out of the binary's embedded filesystem — the list of files to write and the
   ownership rules.
2. **Resolve and guard the target.** `resolveTarget` finds the directory;
   `isSelfHostedRepo` refuses to overwrite VibeKB's own model.
3. **Write files atomically.** `apply.go`'s `writeFileAtomic` writes to
   `dst + ".vibekb-tmp"` then `os.Rename`s it into place, so a reader never sees
   a half-written file.
4. **Integrate shared files via one managed block.** `block.go` edits
   `AGENTS.md` / `CLAUDE.md` only between `<!-- VIBEKB:START v1 -->` and
   `<!-- VIBEKB:END -->`.

## The general concepts

Three ideas show up at once here:

- **Embedded filesystem** — bundling the payload into the binary so a one-line
  install needs no checkout.
- **Atomic file writes** — temp-then-rename to avoid partial files.
- **Idempotent integration** — the managed block makes re-running install a
  no-op.

## Back to VibeKB

Each choice serves *repository safety*: the tool can install offline, can't
corrupt a file if interrupted, and can be cleanly uninstalled. That safety is why
you can trust `vibekb install` on a real project.

## Check your understanding

- Why write to a temp file and rename instead of writing `dst` directly?
- What happens if you run `vibekb install` twice in a row?