# What validation can and cannot prove

## The real behavior

Run (conceptually) `vibekb check` or `php tools/validate.php`. Both load the
model through the *same* loader the guide uses (`guide/lib/Content.php`) and
collect issues: duplicate ids, functionality missing required fields, unknown
`status`/`verification` values, unresolved `depends_on` / memory / file links,
and diagram problems. `tools/validate.php` adds publishable checks (provenance
present, totals reconcile) and **exits non-zero on any error**.

## The crucial distinction

Read the honesty boundary comment in `tools/vibekb.php`:

> this tool *detects* things mechanically (git diff, path existence, a
> render-and-diff). It never *interprets* what a change means for the model —
> that is an agent's job.

This is **mechanical vs. semantic validation**. Mechanical checks prove structure
— references resolve, ids are unique, verification states are from the known
vocabulary. They cannot prove that a human or agent *understood* the software.

## The rendering side

The guide itself is a **front controller**: `guide/index.php` routes by `?view=`,
which keeps it hostable on plain shared hosting and in a subfolder. The same
renderer, driven by a static URL strategy, produces a `/docs` snapshot — an
example of **static site generation**.

## Back to VibeKB

Validation is a gate, not a guarantee of truth. It stops broken references from
shipping while stating clearly that correctness of understanding is still a human
responsibility — exactly the boundary Project Professor draws for its own
artifacts.

## Check your understanding

- Give one thing `vibekb check` *can* prove and one thing it *cannot*.
- Why does `?view=` routing matter for cPanel-style hosting?