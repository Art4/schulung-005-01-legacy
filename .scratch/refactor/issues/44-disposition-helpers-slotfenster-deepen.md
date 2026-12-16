# Deepen DispositionHelpers by splitting slotFenster

Status: ready-for-agent
Blocked by:

Where: `src/DispositionHelpers.php` — `slotFenster()` (from line 65), the private body left after ticket 38 split `nummern` into slot expansion, Masken and Technik append.

Problem: Building person-slot windows (cast resolution, Bestellfenster bounds, Masken keys) still sits in one dense private method. PHPMD at default limits reports cyclomatic complexity 17 / NPath 617 on `slotFenster` (thresholds 10 / 200). Class overall complexity stays at 52 (threshold 50). Ticket 38 named the top-level `nummern` / `pausen` split; this body is still shallow relative to the Bestellung window rules it hides.

Signal: Understandability (PHPMD codesize at default limits) and Domain criticality (Bestellfenster / Maske / slot cast in Geschäftsregeln) — evidence: `src/DispositionHelpers.php:65`. Continues ticket 38.

Observable behaviour of the application stays the same; this is structure only.

## Comments

### Plan

<!-- continuous-refactoring:comment -->
Plan

Combined with tickets 42 and 43 in one merge unit (same Disposition leftovers / Helpers area; larger merge unit).

- **Deepened module:** `DispositionHelpers` — same public job (`nummern` / `pausen` and short helpers), implementation of `slotFenster` split into named private methods (slot fetch / cast list vs Bestellfenster bounds vs row append / Masken keys).
- **Seam:** public `nummern` and `dispo.php` wrappers unchanged.
- **Interface:** still the same public methods; private methods are internal seams only.
- **Locality:** keep the class in `src/DispositionHelpers.php`.
- **Tests that survive:** `tests/Integration/Disposition/DispositionHelpersTest.php`.
- **Pin:** existing characterization in `DispositionHelpersTest` — nummern expands person slot; wrapper match; pausen quiet day. Kind: characterization (already on main). Equivalence script not chosen.
- **What changes and where:** private helpers inside `slotFenster`; `slotFenster` orchestrates.
- **Slices (shared with 42–43):** see ticket 42.
- **Done when:** same Docker checks as ticket 42; Helpers pin cases unchanged; `slotFenster` is an orchestrator rather than one opaque block.
- **Decisions:** Default — private methods named after Bestellung steps, not one extract-per-branch for length alone. Same merge unit as 42 and 43. BC promise none → public seam unchanged.
- **This merge request:** delivers the whole of tickets 42, 43 and 44.
