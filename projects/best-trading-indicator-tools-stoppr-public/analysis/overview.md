# Stoppr — overview

Stoppr is a **Flutter mobile app for quitting sugar**. The product combines a long educational onboarding funnel, subscription paywalls, and a paid “main shell” where users track sugar-free streaks, run craving interventions, make pledges, log food, and participate in community features.

This learning project analyzes the public repository [`best-trading-indicator-tools/stoppr-public`](https://github.com/best-trading-indicator-tools/stoppr-public) at commit `882f8f3c45ab`. The README states the app was banned from the Apple App Store and is published for educational inspiration — treat the code as a textbook, not a template to ship unchanged.

## Who uses it

- **End users** on iOS/Android who want tools for sugar craving recovery.
- **The product team** operating Firebase, Superwall, RevenueCat, Mixpanel, and related services behind the client.
- **Learners / engineers** reading this public snapshot to understand a real subscription Flutter architecture.

## What it is responsible for

Observed in source:

1. **Cold-start orchestration** in `lib/main.dart` — initialize env, payments, Firebase, analytics, then choose the first screen.
2. **Onboarding-first monetization** — many screens of questionnaire/education before `PrePaywallScreen`.
3. **Access control via Superwall + RevenueCat** — Firestore subscription fields are not the authority for granting paid access.
4. **Home-hub recovery loops** — streak timer, relapse logging, panic intervention, pledges, plus launches into nutrition/recipes/fasting/accountability.
5. **Android home-screen widgets** that deep-link into Flutter features via `stoppr://…`.

## What it is not (in this repo)

- **Not a full backend monorepo.** Cloud Function *call sites* exist (`generateShareToken`, etc.); implementations are not in this tree.
- **Not a declarative GoRouter app.** `app_router.dart` is a fade-transition helper; routing gates live in `main.dart` and screen `BlocListener`s.
- **Not secret-free by accident of design.** Env key *names* appear; this analysis never copies secret *values*. The public `.env.local` uses placeholders.

## Mental model (one sentence)

**A Flutter client that withholds the main recovery app until Superwall/RevenueCat say the user is paid, after teaching them why they should care — then runs streak, panic, and pledge loops from a Home hub backed by Firebase and local prefs.**
