# What Stoppr actually is

## Start from the package name

Open `pubspec.yaml`. The package is named `stoppr` with description **"Stop your sugar cravings"**. Dependencies immediately tell you the kind of product this is:

- **Flutter UI** + `flutter_bloc` for state
- **Firebase** (Auth, Firestore, Messaging, Analytics, Storage, …)
- **Superwall** + **RevenueCat** for paywalls and entitlements
- **Mixpanel**, camera, dotenv, secure storage, and AI HTTP clients

This is not a toy sample. It is a production-shaped subscription client for a behavioral health / habit product.

## How the code is arranged

Look at `lib/`:

- `lib/core/` — shared services (auth, streak, subscription, analytics, config)
- `lib/features/` — product surfaces (onboarding, app/home, nutrition, community, learn, …)
- `lib/main.dart` — the oversized entrypoint that boots SDKs **and** decides the first screen

That split is **feature-first module layout**: features own screens; core owns cross-cutting mechanisms. Home still reaches across features because it is the product hub.

## What this public repository includes — and omits

**Includes:** the Flutter client, Android/iOS shells, Firestore rules, and documentation.

**Omits (important):** Cloud Function *implementations*. You will see callables like `generateShareToken` in `SharingService`, but the server code is not here. Treat backend behavior beyond the client contract as **unknown** unless proven.

Also note `lib/core/config/env_config.dart`: API keys are read from dotenv. The public tree's env file uses placeholders. That is the **environment secret boundary** — reference that secrets exist; never copy values into Project Professor artifacts.

## The general concept

Large mobile products stay navigable when **features** and **shared mechanisms** are separated, and when **secrets stay outside source**. Stoppr demonstrates both — imperfectly in places (a 3k+ line `main.dart`), but clearly enough to learn from.

## Back to Stoppr

If you only remember one sentence: **Stoppr is a Flutter client that sells a sugar-recovery toolkit behind Superwall/RevenueCat, after a long onboarding story, with Firebase as the synced datastore.**

## Check your understanding

- Where would you put a new “water reminder” feature folder, and where would a shared notification helper go?
- Why is it dishonest to claim you fully understand share-invite security from this repo alone?

Then try the Module 1 exercises.
