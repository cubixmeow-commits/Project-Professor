# The knowledge lives in the repository

## The real behavior

Open `examples/sousmeow/.vibekb/`. There is no database anywhere in VibeKB — this
directory *is* the knowledge base. It contains a `manifest.json`, a
`functionality/` folder of records, a `system/` model, `diagrams/` with JSON
topologies, and `memory/` for warnings and decisions.

Look at one record, `functionality/records/run-recipe.md`. It is Markdown with a
YAML front-matter header:

```yaml
id: run-recipe
type: functionality
verification: verified-from-source
files: [app/Controllers/RunnerController.php, ...]
```

## The general concept

This is the idea of **durable knowledge artifacts**: understanding is stored as
plain, versionable Markdown/JSON that is itself the source of truth — not locked
inside a database or a generated website. The functionality record, not a file
listing, is the primary unit.

## Honesty is built into the data

Notice `verification: verified-from-source`. Every record and every diagram edge
carries a **verification state**. The model loader (`guide/lib/Content.php`)
rejects unknown verification values, so the model cannot quietly assert things at
uniform confidence. That is why the same VibeKB idea underpins Project Professor,
which you are reading right now.

## Back to VibeKB

Because the artifacts are durable, the rendered guide can be regenerated or
replaced entirely and the accumulated understanding survives. The website is a
*view*; the `.vibekb/` files are the truth.

## Check your understanding

- Where would a fact about "how login works" live — in the database, the HTML,
  or a functionality record?
- What does the loader do if a record claims `verification: totally-sure`?