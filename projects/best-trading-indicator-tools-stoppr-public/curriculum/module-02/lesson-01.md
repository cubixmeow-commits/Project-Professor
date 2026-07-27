# Onboarding-first, then the paywall

## Real repository behavior

Stoppr does **not** open on a hard paywall. Unauthenticated users enter `OnboardingPage` and walk a long educational/questionnaire funnel under `lib/features/onboarding/`.

Progress is a cursor:

- `OnboardingProgressService` stores `onboarding_current_screen` (and related questionnaire indexes) in SharedPreferences
- Authenticated users can also mirror progress fields to Firestore
- On cold start, `_getTargetScreenFromProgress` rebuilds the widget for the saved enum

Near the end, `OnboardingCard2Screen` navigates to **`PrePaywallScreen`**, which calls `Superwall.shared.registerPlacement(...)`. In this public commit, placement ID strings look like placeholders — so we can verify the *mechanism*, not the live campaign names.

## Completing onboarding is a paid action

Read `markOnboardingComplete` in `onboarding_progress_service.dart`. In non-debug builds it:

1. Requires a real `userId`
2. Calls `SubscriptionService.isPaidSubscriber`
3. **Returns without flipping the flag** if unpaid
4. Only then sets local `onboarding_completed` and Firestore `onboardingCompleted`

Debug/TestFlight deliberately bypass the gate for QA.

## The general concept

**Onboarding-first monetization** delays pricing until after value demonstration. A **progress resume cursor** keeps that long funnel from restarting at zero after process death. A **remote paywall placement** lets marketing change paywall creative without a store release — at the cost of environment-specific IDs you may not see in a scrubbed public tree.

## Back to Stoppr

Cold start still enforces the business rule: onboarding complete + unpaid → `PrePaywallScreen` again. The funnel and the gate are partners.

## Check your understanding

- Why might `markOnboardingComplete` refuse a logged-in free user who finished every educational screen?
- What two stores can hold onboarding progress, and which does cold start prefer for the *completion* flag?

Then try the Module 2 exercises.
