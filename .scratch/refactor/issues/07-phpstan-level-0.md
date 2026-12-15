# Introduce PHPStan Level 0

Status: open
Blocked by: 03

Search words: PHPStan Level 0, PHPStan

Static analysis introduced green at level 0 so defects show up without running the app, with a baseline for existing findings.

**Merge request will contain:** `phpstan/phpstan` as a dev dependency, `phpstan.neon` at level 0 with paths and baseline include, initial `phpstan-baseline.neon`, green `phpstan analyse`, and a CI gate once a CI Runner exists. No level above 0 in this change.

## Comments
