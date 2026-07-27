# One model loader, discovered and delegated

## The real behavior

In Module 1 you saw `delegatedCommands`. Now trace what "delegate" means. When
you run `vibekb check`, `cli.delegate` calls `phpcore.Discover()`
(`internal/phpcore/phpcore.go`), which:

- resolves a PHP executable (`FindPHP`), and
- walks up from the working directory to find the VibeKB repo root and the
  `vibekb.php` tools script (`locateToolsScript`).

If either is missing, the CLI prints an actionable error instead of guessing. If
both are present, it runs `tools/vibekb.php check` — and *that* PHP script is the
only place the model is parsed.

## The general concept

**Single source of truth.** There is one implementation of model parsing,
validation, and generation. The Go front-end owns none of it; it discovers and
delegates. The package doc says it plainly: the Go side "never re-implements
them; it locates them and hands off, preserving exactly one implementation of
every model-semantic operation."

## Back to VibeKB

This is what lets the CLI be a tiny static binary *and* stay correct. Two loaders
would eventually disagree; one loader cannot disagree with itself.

## Check your understanding

- If model validation logic changes, how many implementations must be updated?
- What are the two things `phpcore.Discover()` must find before delegating?