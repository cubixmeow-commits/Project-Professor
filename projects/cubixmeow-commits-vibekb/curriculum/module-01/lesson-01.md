# What VibeKB actually is

## Start from the binary

Open `cmd/vibekb/main.go`. The entire program body is:

```go
func main() {
    os.Exit(cli.Run(os.Args[1:]))
}
```

That is not an accident of style — it is the architecture. The Go binary is a
**thin front-end**. It exists to give developers one professional command with a
real install story, and then to get out of the way.

## Where does the real work happen?

Look at `internal/cli/cli.go`. It keeps a small map called `delegatedCommands`:

```go
var delegatedCommands = map[string]bool{
    "status": true, "check": true, "affected": true,
    "bootstrap": true, "validate": true, "generate": true,
}
```

Commands in this set are **not** implemented in Go. `Run` forwards them to the
PHP core (we trace exactly how in Module 3). Only language-independent commands
— `version`, `doctor`, `install` — are native.

## The general concept

This is **separation of concerns** joined with a **thin CLI front-end**: each
half of the system has one clear job. Go owns portable packaging and
diagnostics; PHP owns everything about the *model*. Neither half re-implements
the other.

## Back to VibeKB

Why split it this way? A single static Go binary installs beautifully (brew,
winget, curl) but re-writing the whole model loader in Go would mean maintaining
two implementations that could disagree. By delegating, VibeKB keeps the good
install story *and* a single model implementation.

## Check your understanding

- If you ran `vibekb doctor`, does any PHP run? What about `vibekb check`?
- Which file would you change to add a new *native* command, and which to add a
  new *delegated* one?

Then try the exercises below.