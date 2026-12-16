# Deepen Casting wechselAction into a clearer Besetzung module

Status: ready-for-agent
Blocked by:

Where: `src/casting.php` — method `wechselAction()` (from line 63) and nearby casting helpers/views (`src/casting-view.php`).

Problem: Role and cover changes for Besetzung sit in one branching method (PHPMD cyclomatic complexity 16, NPath 1520 at default limits) with short variables and mixed persistence. Cover and frozen-role rules are hard to follow next to the disposition path.

Signal: Understandability (PHPMD complexity on `wechselAction`) and Domain criticality (Besetzung / Sprachfreigabe path in Geschäftsregeln) — evidence: `src/casting.php:63`, PHPMD codesize at default limits. Untested: no unit test reaches casting.

Observable behaviour of the application stays the same; this is structure only.

## Comments
