# The streak clock and what resets it

## Real repository behavior

`StreakService` (`lib/core/streak/streak_service.dart`) models the sugar-free streak as **elapsed time since `streak_start_timestamp`**. It keeps a ticking `StreakData` stream (days/hours/minutes/seconds) rather than only bumping an integer each midnight.

`resetStreakCounter()`:

1. Writes `streak_start_timestamp` = now into SharedPreferences
2. Emits a zeroed `StreakData`
3. Updates Firestore via `UserRepository` (when logged in)
4. Refreshes Android HomeWidget data

That is a **dual-write** to local + cloud (+ widget surface).

## Relapse is a different store

Home’s daily check-in path logs a relapse through `RelapseService`, which appends ISO timestamps to SharedPreferences `relapses_list`. **That service does not write Firestore.** Then Home calls `resetStreakCounter()`.

So one user action produces:

- a **local-only event log** (relapse history for charts)
- a **synced clock rewrite** (streak start)

Reinstall implications differ for each.

## Pledges add a pending check-in

`PledgeService` starts a timed pledge (local + `users/{uid}/pledges/...`). When the window ends, a **pending check-in** flag causes Home to show `PledgeCheckInWidget`. `savePledgeCheckIn` writes the outcome and clears local active state. Starting ≠ finishing.

## The general concept

**Streak-as-elapsed-time** makes “reset” mean “move the origin.” **Dual-write** keeps widgets snappy and accounts portable. **Local-only logs** are a conscious (or legacy) sync boundary — do not invent cloud behavior that is not in the service. **Pending check-in** separates commitment from outcome.

## Check your understanding

- If Firestore is unreachable during `resetStreakCounter`, what still updates?
- Why can profile relapse charts disagree with another device’s history even when streaks match?

Then try the Module 3 exercises.
