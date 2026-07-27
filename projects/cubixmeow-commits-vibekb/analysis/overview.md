# Overview

**VibeKB is a living, repository-owned software knowledge base.** It reads a
codebase read-only, builds a durable model of *what that software currently
does* — organized around functionality rather than file dumps — and renders that
model as a guide. The knowledge lives inside the repository as plain Markdown and
JSON; the website is only a view of it.

## What the software is

VibeKB has two halves that meet at a deliberate boundary:

- A **Go command-line front-end** (`cmd/`, `internal/`) shipped as a single
  static binary. It gives developers one professional command — `vibekb` — with
  a real install story (brew / winget / curl) and owns only the
  language-independent commands: `version`, `doctor`, and a fully native
  `install`.
- A **canonical PHP core** (`guide/`, `tools/`) that owns everything semantic:
  parsing the model, validating it, mapping files to functionality, and
  generating output.

For any model-semantic command (`status`, `check`, `validate`, `generate`), the
Go CLI discovers PHP and delegates. There is intentionally **one** model
implementation, so the two halves can never drift apart.

## Who uses it

Developers and coding agents working inside a repository. A developer runs
`vibekb install` once to scaffold a `.vibekb/` model, then an agent maintains
that model as the software changes, and anyone reads the rendered guide to
understand the system.

## Inputs and outputs

- **Input:** a target repository (read-only) and the developer/agent's analysis.
- **Durable output:** the `.vibekb/` model — a manifest, functionality records,
  a system model, source-grounded diagrams with JSON topologies, and memory
  (warnings and decisions).
- **Rendered output:** a live PHP guide, or a static `/docs` snapshot for
  GitHub Pages.

## Persistence and runtime

There is no database. State is files in the repository. The guide and tools run
on PHP 8.2+ with no Composer, Node, or network — the same simple-hosting posture
Project Professor itself targets. The Go toolchain is needed only to *build* the
binary; end users receive a prebuilt one.

## The one idea that explains the rest

The repository owns its own knowledge, the knowledge is honest about how fresh
and how verified it is, and there is exactly one implementation of the model.
Every other design choice serves those three commitments.