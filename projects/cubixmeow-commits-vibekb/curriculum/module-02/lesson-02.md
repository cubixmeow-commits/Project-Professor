# Provenance and freshness

## The real behavior

Read the top of `guide/lib/Provenance.php`. It insists on separating two facts
that are easy to conflate:

1. The **source** being explained — its repository, branch, and *the commit that
   was actually analyzed*, plus when it was last verified.
2. The **generation** event that produced this particular output.

The example manifest shows the source side directly:
`source_commit: "c1617ab (2026-07-16)"`, `updates_automatically: false`, and a
`freshness_note` telling the reader to re-verify before trusting a claim.

## The general concepts

- **Provenance** — an honest record of exactly what was analyzed and when.
- **Freshness boundaries** — being explicit that the explanation reflects one
  commit and does *not* silently update.

## Why it matters

Provenance depends on durable artifacts (Module 2, Lesson 1): you can only record
"this describes commit X" if the knowledge is a durable thing separate from the
live code. And freshness depends on provenance: without a recorded commit, you
cannot state a boundary.

## Back to VibeKB

This is the discipline Project Professor inherits: every learning project — the
one you are reading included — states the commit it describes and warns that the
source may have moved on. A guide that pretended to be always-current would be
lying.

## Check your understanding

- Why is it wrong for the guide to say "Last meaningful update: today"?
- What must change for a stale guide to become fresh again?