# Understanding VibeKB — curriculum

The repository is the textbook. This course teaches VibeKB from its actual source
outward, shortest honest path first.

1. **Meet VibeKB** — what it is; follow `vibekb install` through the code.
2. **The durable model** — the `.vibekb/` artifacts, verification states,
   provenance and freshness.
3. **One source of truth** — how the Go CLI discovers PHP and delegates.
4. **Repository-safe integration** — atomic writes and the idempotent managed
   block.
5. **Validation & rendering** — what the gate can/can't prove; the guide as a
   view.
6. **Prove you understand it** — trace, diagnose, and predict across the system.

Every lesson is grounded in real files (`cmd/vibekb/main.go`, `internal/...`,
`guide/lib/...`, `tools/...`, `.vibekb/...`). Claims are tagged with honest
verification states; a few areas (static generation, full template payload) are
`supported`/`inferred`, not line-traced.