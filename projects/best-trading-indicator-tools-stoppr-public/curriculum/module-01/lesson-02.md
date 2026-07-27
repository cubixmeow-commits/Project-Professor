# Follow a cold start through main.dart

## Real repository behavior

Open `lib/main.dart` and find `main()`. Before `runApp`, the app:

1. Loads dotenv (`.env`)
2. Configures **RevenueCat** early via `EnvConfig` keys
3. Sets an OpenAI key, initializes cameras
4. Initializes **Firebase** + Crashlytics policy
5. Brings up notifications, Crisp, Quick Actions, `AuthService`, Mixpanel, AppsFlyer
6. On Android, may configure **Superwall** early
7. Then `runApp(MyApp(...))`

After the widget tree mounts, `_MyAppState._initializeAppLogic` finishes Superwall configuration and calls **`_checkOnboardingProgress()`** — this is the real router for launch.

## The decision tree (verified)

For an authenticated user, `_checkOnboardingProgress`:

1. Reads **Firestore** `users/{uid}.onboardingCompleted`
2. If still false, falls back to **SharedPreferences** `onboarding_completed`
3. Asks `SubscriptionService.isPaidSubscriber`
4. May also ask `hadExpiredTrial`

Rough outcomes:

| Onboarding complete? | Paid? | First screen |
|----------------------|-------|--------------|
| no | yes | `MainScaffold` (and mark complete) |
| no | no | resume via `_getTargetScreenFromProgress` |
| yes | yes | `MainScaffold` or first-subscribe congratulations |
| yes | no / expired trial | `PrePaywallScreen` |
| no user | — | `OnboardingPage` |

Widget launches can override the wrap with a direct target from `pending_widget_deeplink`.

## The general concept

This is **imperative startup routing** combined with **dual persistence verification**. Many Flutter apps use GoRouter redirects; Stoppr instead runs procedural checks after init. Completion is verified on server first, then device — so reinstalls can still recover a completed account when Firestore has the flag.

Also notice: **`lib/core/navigation/app_router.dart` only builds a fade route.** Looking there for auth redirects is a dead end.

## Back to the repository

`SubscriptionService.isPaidSubscriber` (in `lib/core/subscription/subscription_service.dart`) is the access oracle used by this tree. It grants access for `kDebugMode`, TestFlight, and two special emails, then checks Superwall active status **or** RevenueCat entitlements — **not** Firestore. That is **subscription as access control**.

## Check your understanding

- If Firestore says complete=false but prefs say true, what happens?
- If you search the repo for `GoRouter`, will you find the cold-start gate?

Then try the Module 1 exercises.
