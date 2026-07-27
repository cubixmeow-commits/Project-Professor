# Purchase bridge into the main shell

## Real repository behavior

Paywalls are shown by **Superwall**, but store fulfillment is implemented in **`SuperwallPurchaseController`** (`lib/core/superwall/superwall_purchase_controller.dart`). That class extends Superwall's `PurchaseController` and performs App Store / Play purchases through **RevenueCat** (`purchases_flutter`), then syncs subscription status back to Superwall.

After success, **`PostPurchaseHandler`** (`lib/core/subscription/post_purchase_handler.dart`) runs product-aware side effects: update the user document, initialize streak state, and navigate toward congratulations UI. `main.dart` also participates as a `SuperwallDelegate` (for example setting `first_time_subscribed` so the next open can show `CongratulationsScreen1`).

## Auth state carries paid vs free

`AuthCubit` listens to `AuthService.authStateChanges`. After sign-in it checks RevenueCat and emits richer states such as `authenticatedPaidUser` / `authenticatedFreeUser` (see `auth_state.dart`). Special-case emails are forced to paid.

`OnboardingScreen3` uses a `BlocListener` so:

- paid → `pushAndRemoveUntil` **`MainScaffold`**
- free → continue deeper onboarding

That is a **Cubit auth state machine**: navigation reacts to typed states instead of ad-hoc `getCustomerInfo()` calls in every button handler.

## The general concept

A **purchase controller bridge** separates “show paywall UI” from “own receipt truth.” **Post-purchase side effects** are easy to scatter; Stoppr centralizes many of them in `PostPurchaseHandler`. Together with subscription-as-access-control, these pieces explain how money becomes `MainScaffold`.

## Back to Stoppr

`MainScaffold` (`lib/features/app/presentation/screens/main_scaffold.dart`) is the paid tab shell (Home, Learn, Rewire, Community, Profile). Everything in Modules 3–4 assumes the user has crossed this bridge.

## Check your understanding

- If Superwall shows the paywall but RevenueCat has no entitlement, should `isPaidSubscriber` return true from the RevenueCat branch alone?
- Where would you look to change what happens *immediately after* a successful purchase without editing every paywall screen?

Then try the Module 2 exercises.
