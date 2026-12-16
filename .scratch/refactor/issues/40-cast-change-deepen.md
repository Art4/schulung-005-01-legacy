# Deepen CastChange by splitting Einzelabdeckung and Stammbesetzung

Status: ready-for-agent
Blocked by:

Where: `src/CastChange.php` — `apply()` (from line 14), the body gathered in ticket 32 from `BesetzungController::wechselAction`.

Problem: Einzelabdeckung (`op=abdeckung`) and Stammbesetzung übernehmen/aufheben still share one branching method with cover / frozen_role / Bond-Vampir / Sprachfreigabe side effects. PHPMD at default limits reports cyclomatic complexity 16 and NPath 1520 on `apply` (thresholds 10 / 200). The extract moved the seam; the module is still shallow relative to the Besetzung rules it hides.

Signal: Understandability (PHPMD codesize at default limits) and Domain criticality (Besetzung / Sprachfreigabe / Einzelabdeckung in Geschäftsregeln) — evidence: `src/CastChange.php:14`. Continues ticket 32. Hot spot behind `src/casting.php` in recent history.

Observable behaviour of the application stays the same; this is structure only.

## Comments

### Plan

<!-- continuous-refactoring:comment -->
Plan

Combined with tickets 39 and 41 in one merge unit (same Disposition / Besetzung area; larger merge unit).

- **Deepened module:** `CastChange` — same public job (`apply`), implementation split so Einzelabdeckung and Stammbesetzung übernehmen/aufheben are named private methods instead of one dense `apply` body.
- **Seam:** `CastChange::apply(\PDO $db, MiniOrm $orm, array $form): int` unchanged; controller delegate unchanged.
- **Interface:** still one public method; private methods are internal seams only.
- **Locality:** keep the class in `src/CastChange.php`; leave `MiniOrm` / `Rolle` where they are.
- **Tests that survive:** `tests/Integration/Casting/CastChangeTest.php`.
- **Pin:** existing characterization tests in `CastChangeTest` — abdeckung with Sprachfreigabe; Bond/Vampir conflict; controller delegate. Kind: characterization (already on main). Equivalence script not chosen.
- **What changes and where:** private methods on `CastChange` for (1) Einzelabdeckung, (2) Stammbesetzung change with cover/frozen_role and Prüflogik; `apply` only routes by `op`.
- **Slices (shared with 39 and 41):** see ticket 39.
- **Done when:** same Docker checks as ticket 39; Besetzung pin cases unchanged; `apply` is an orchestrator.
- **Decisions:** Default — private methods named after Besetzung ops (`einzelabdeckung` / `stammbesetzung`). Same merge unit as 39 and 41. BC promise none → public seam unchanged.
- **This merge request:** delivers the whole of tickets 39, 40 and 41.
