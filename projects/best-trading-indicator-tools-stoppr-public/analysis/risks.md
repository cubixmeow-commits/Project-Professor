# Risks and honest gaps

## Security / secrets

- Runtime loads `.env` via `flutter_dotenv`; `EnvConfig` exposes many third-party keys. **Never commit real values.** This analysis only notes that key *names* exist.
- Hardcoded special-case emails in `SubscriptionService` / `AuthCubit` grant paid access — dangerous if copied into production forks without review.
- `kDebugMode` and TestFlight paths grant full paid access by design.

## Architectural risks for learners

- Assuming GoRouter/auto_route owns auth redirects will send you to the wrong file.
- Assuming every user event syncs to Firestore will mis-predict relapse history and fasting data.
- Assuming `lib/features/panic/BreathingExercisePanicScreen` is the crisis flow — the live path is under `features/app/.../panic_button/` + `PanicFlowManager`.

## Incomplete public snapshot

- Cloud Function implementations are absent; only callable names are known from the Flutter client.
- Superwall placement campaign IDs appear scrubbed/placeholder.
- `stoppr://accountability` is emitted by a widget but no matching Flutter host case was found in the inspected `main.dart` switch — likely a wiring gap.

## Product / legal context

- README: app was banned from the App Store; repo is educational. Do not treat analysis as permission to redistribute a store build.
