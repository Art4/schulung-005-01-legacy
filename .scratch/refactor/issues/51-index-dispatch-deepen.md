# Deepen index.php dispatch behind a thinner front controller

Status: done
Blocked by:

Where: `src/index.php` — function `dispatch()` from line 21 through the composition-root call at the bottom. Path allow-list, method gate, Brett rendering, Raumplan / Änderungen controllers, session + CSRF, Disposition / Besetzung op→action map and error handling still sit in one function.

Problem: Every HTTP concern of the app edge shares one dense body. PHPMD at default codesize limits reports cyclomatic complexity 23 and NPath complexity 491520 on `dispatch` (thresholds 10 / 200). A change to CSRF, the Disposition op map, or Brett routing forces reading the whole front controller. The function is shallow relative to the routing and session rules it hides.

Signal: Tooling pressure (PHPMD CyclomaticComplexity / NPathComplexity at default limits) and Understandability — evidence: `src/index.php:21`. Hot spot (13 touches in the last 300 commits). Domain criticality: every Disposition / Besetzung write path goes through this edge.

Observable behaviour of the application stays the same; this is structure only.

## Comments

### Plan

<!-- continuous-refactoring:comment -->
Plan

Combined with tickets 52 and 53 in one merge unit (same leftover Disposition / HTTP surface; larger merge unit).

- **Deepened modules:** (1) `AppFront` in `src/AppFront.php` — one job: HTTP path/method gate, Brett, session/CSRF and Disposition/Besetzung op routing formerly inlined in `dispatch()`; `index.php` stays the composition root and calls `AppFront::dispatch`. (2) `RehearsalScheduler` — same public job (`apply`); `validierenUndBauen` split into field validation / status / row build; `nachbuchung` split into Vormerkung override, journal notes, publication freeze, Dispositionsfreigabe note. (3) `RehearsalClash` — same public job; `raumPuffer` split so shared-setup padding reduction is a named private helper.
- **Seam:** `AppFront::dispatch(Request): Response`; `RehearsalScheduler::apply`; `pruef` / `RehearsalGuard::assertAllowed` (clash via Guard).
- **Interface:** `AppFront` exposes one public method; Scheduler / Clash public surfaces unchanged; private methods are internal seams only.
- **Locality:** routing/session stay in `AppFront`; Termin validation vs after-save journal stay in Scheduler; Raum padding stays in Clash. Procedural wrappers in `dispo.php` stay put.
- **Tests that survive:** `RehearsalSchedulerTest`, `RehearsalGuardTest`, other Disposition pins. New: `AppFront` routing pin (404 / 405 / `/`→`/brett`).
- **Pin:** (1) existing Scheduler / Guard characterization — run green before structure moves. (2) new `tests/Integration/Http/AppFrontTest.php` — unknown path → 404; bad method → 405 with Allow; `/` GET → 303 to `/brett`. Kind: characterization. Equivalence script not chosen: Response objects / no dual implementation.
- **What changes and where:** add `AppFront`; slim `dispatch` in `index.php` to require + call; split Scheduler and Clash private bodies; update requires.
- **Slices:** (1) pin AppFront routing (+ keep existing pins green); (2) extract `AppFront` + index composition root; (3) deepen Scheduler `validierenUndBauen` / `nachbuchung`; (4) deepen Clash `raumPuffer`; (5) Docker checks green.
- **Done when:** `HOST_UID=$(id -u) HOST_GID=$(id -g) docker compose run --rm app php vendor/bin/phpunit` green; `phpstan analyse` OK; `php-cs-fixer check` zero fixable; `phpmd analyze src/Theater` OK; Theater coverage floor holds; PHPMD codesize at default limits no longer flags `dispatch`, Scheduler `validierenUndBauen`/`nachbuchung`, or Clash `raumPuffer`.
- **Decisions:** Default — `AppFront` as transitional non-`Theater\` class beside controllers (same pattern as tickets 42–50), not a full Theater\ move yet. Default — private methods on Scheduler/Clash (same pattern as tickets 44–50). Same merge unit for 51–53. BC promise none → HTTP status codes and Disposition/Besetzung behaviour stay identical. Principle weighed: reader load — named route/session helpers over one 100-line function; technique: extract module + deepen private bodies.
- **This merge request:** delivers the whole of tickets 51, 52 and 53.


### Prepared for Driver (local, no forge)

<!-- continuous-refactoring:comment -->
Prepared branch for merge (no remote forge).

Branch `refactor/51-53-dispatch-scheduler-clash-deepen` delivers tickets 51, 52 and 53 together.

Tip: `d3d91c21f246d880533c3e8c748d6a853fc0c967` (branch tip; use git rev-parse)

See ticket 51 for pin, change and checks. Merge after Driver approval: git checkout main && git merge --ff-only refactor/51-53-dispatch-scheduler-clash-deepen, then set tickets 51-53 Status: done.


### Merged

Branch `refactor/51-53-dispatch-scheduler-clash-deepen` merged into `main` (local ff-only).
