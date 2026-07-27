# Panic sessions and stoppr:// entrypoints

## Real repository behavior

The live craving intervention is **not** primarily `lib/features/panic/presentation/breathing_exercise_panic_screen.dart` (that screen appears unwired). The path Home uses is:

1. Panic affordance → `WhatHappeningScreen`
2. Continue → `PanicTricksIntroScreen`
3. `PanicFlowManager.initializeRandomFlow()` shuffles coping tricks and forces `sugaryTreat` last
4. `getNextScreen()` walks trick → FeelingNow → connector patterns until congratulations

All of that state is **static/in-memory**. There is no Firestore “panic session” document in this flow. Kill the app, lose the path — by design of the orchestrator.

## Widgets are alternate front doors

Android Kotlin providers (e.g. `PanicWidgetProvider`) launch `stoppr://panic` (and siblings for pledge/home/meditation/accountability). Flutter stores a `pending_widget_deeplink` and, after bootstrap, switches hosts to concrete screens (`WhatHappeningScreen`, `PledgeScreen`, …).

**Honest gap:** `AccountabilityWidgetProvider` exists, but the inspected `main.dart` switch had **no `accountability` case**. Native and Flutter can drift.

## The general concept

**In-memory flow orchestration** is perfect for short crisis UX and wrong for anything you must audit later. **Deep-link entrypoints** + a **native–Flutter bridge** let OS surfaces open features before Dart is ready — usually by queueing an intent across startup routing.

## Back to Stoppr

Panic from Home and panic from a widget converge on the same first screen, then the same manager. That convergence is the architectural win; the accountability miss is the maintenance lesson.

## Check your understanding

- Where is the shuffle implemented, and which trick cannot appear first?
- What evidence would convince you the accountability widget deep link is fixed in a later commit?

Then try the Module 4 exercises.
