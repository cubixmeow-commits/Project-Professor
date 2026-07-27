# Architecture

## Shape of the repository

```text
lib/
  main.dart              # bootstrap + cold-start routing + Superwall delegate
  core/                  # cross-cutting services (auth, streak, subscription, …)
  features/              # product areas (onboarding, app/home, nutrition, …)
android/ … ios/          # native shells; Android widgets under kotlin/com/stoppr
firestore.rules          # intended data model / access policy
```

About **342 Dart files** under `lib/`. State management is primarily **Cubit/Bloc** (`flutter_bloc`) with freezed-style auth states. Persistence is a mix of **SharedPreferences** (fast local / widgets) and **Cloud Firestore** (account sync), with a few **local-only** domains (notably relapse history and fasting logs in the current client).

## Major subsystems

| Subsystem | Role | Confidence |
|-----------|------|------------|
| App bootstrap (`main.dart`) | SDK init + first-screen decision tree | verified |
| Auth (`AuthService` / `AuthCubit`) | Firebase identity + paid/free classification | verified |
| Onboarding progress | Screen cursor + completion flags | verified |
| Subscription gating | Superwall UX + RevenueCat entitlements | verified |
| Main shell / Home | Tab navigation + feature hub | verified |
| Streak / relapse / pledges | Core recovery loops | verified |
| Panic flow | In-memory craving intervention | verified |
| Nutrition / community / learn / recipes | Supporting feature modules | supported |
| Android widgets | Native entrypoints into Flutter | supported |
| Cloud Functions | Called but not implemented here | unknown (bodies) |

## Control plane vs data plane

**Control plane (who may enter the app):**

1. Is there a Firebase user?
2. Is onboarding complete? (Firestore `onboardingCompleted`, else local `onboarding_completed`)
3. Is the user paid? (`SubscriptionService.isPaidSubscriber` → Superwall **or** RevenueCat; debug/TestFlight/special emails bypass)

**Data plane (what the paid app does):**

- Streak clock from `streak_start_timestamp` (local + Firestore + HomeWidget)
- Panic session orchestration in static memory
- Pledges under `users/{uid}/pledges`
- Nutrition logs, community posts, learn progress, etc.

## Deliberate oddities worth learning from

1. **`app_router.dart` is misnamed for expectations** — no auth redirect graph.
2. **`anonymous_auth_service.dart` is an empty file**; anonymous auth is `FirebaseAuth.instance.signInAnonymously()` at call sites.
3. **Access bypasses are explicit in source** (debug, TestFlight, reviewer emails) — important for security review of real forks.
4. **Public scrubbing** — Superwall placement IDs and env values look placeholder; behavior of live campaigns cannot be verified from this tree alone.
5. **Fasting Firestore rules vs client** — rules/indexes still mention `fasts`, while `FastingRepository` comments that Firestore adapter was removed (local prefs only).

## How to read this codebase

Start at `lib/main.dart` → `_checkOnboardingProgress`, then `SubscriptionService.isPaidSubscriber`, then `MainScaffold` / `HomeScreen`. Treat feature folders as satellites of that hub. Use `firestore.rules` as a map of collections you should expect repositories to touch.
