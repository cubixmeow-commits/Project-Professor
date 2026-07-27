# Curriculum — Understanding Stoppr

**Goal:** Build a mental model of Stoppr as a subscription Flutter client: how it boots, whom it lets in, and how Home runs streak / panic / pledge loops.

**Assumed:** You can read Dart/Flutter structure and know roughly what Firebase Auth and Firestore are.

## Module 1 — Meet Stoppr

What the software is, how `lib/core` vs `lib/features` is organized, and how `main.dart` chooses the first screen after initializing SDKs.

## Module 2 — Onboarding, paywalls, and access

Why paywalls come late, how progress resumes, how Superwall + RevenueCat gate `markOnboardingComplete` and `MainScaffold`, and how a purchase becomes a working session.

## Module 3 — Streaks, relapses, and pledges

The sugar-free streak as elapsed time, dual-write reset, local-only relapse logs, and the pending pledge check-in pattern.

## Module 4 — Panic flow and widget entrypoints

In-memory panic orchestration and Android `stoppr://` deep links — including an honest gap for accountability.

## How to study

Always pair a lesson with its exercises. Prefer tracing the cited files over memorizing this markdown. When something cannot be verified in this public commit, the materials mark it `supported`, `inferred`, or `unknown`.
