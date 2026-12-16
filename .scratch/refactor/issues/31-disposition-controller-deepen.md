# Deepen DispositionController behind a thinner HTTP edge

Status: ready-for-agent
Blocked by: 30

Where: `src/mvc.php` — class `DispositionController` (`terminAction`, `aufrufAction`, `tagAction`, `listeAction`).

Problem: The controller owns booking orchestration, validation, SQL updates and view wiring in one class. PHPMD at default limits reports overall class complexity 91 (threshold 50); `terminAction` alone is cyclomatic complexity 33. HTTP and disposition rules stay tangled, so safe change needs the whole class in mind.

Signal: Understandability (PHPMD ExcessiveClassComplexity / high method complexity) and Low leverage of the controller surface — evidence: `src/mvc.php:3`, `terminAction` at line 36, PHPMD codesize at default limits. Stronger once ticket 30 has pulled Prüflogik behind a module.

Observable behaviour of the application stays the same; this is structure only.

## Comments
