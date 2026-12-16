# PHPMD: take in the remaining rules — in place

Status: done
Blocked by:

Search words: PHPMD: take in the remaining rules, PHPMD

PHPMD keeps complexity and smell rules from growing unnoticed. The remaining-rules stage is already met: `phpmd.xml.dist` has no `<exclude>` commented `Not yet:` and no rollout ruleset exists (adoption on ticket 19 took the default sets with zero findings).

Evidence: `phpmd.xml.dist` (cleancode, codesize, design, naming, unusedcode); ticket 19 comments (no Not yet excludes, no baseline).
