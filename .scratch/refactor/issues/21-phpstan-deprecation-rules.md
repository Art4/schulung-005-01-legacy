# Introduce PHPStan Deprecation Rules

Status: claimed
Blocked by: 17

Search words: PHPStan Deprecation Rules, PHPStan

Enable PHPStan's deprecation rules extension on the current config so deprecated PHP and library APIs surface before upgrades.

**Merge request will contain:** deprecation ruleset include in `phpstan.neon`, dependency if required, green `phpstan analyse`.

## Comments

### Plan

Batched with tickets 19, 20, 22 on branch `refactor/19-22-guardrails-tooling`.

- **What changes and where:** `composer.json` / lock add `phpstan/phpstan-deprecation-rules` ^2; `phpstan.neon` includes `vendor/phpstan/phpstan-deprecation-rules/rules.neon`. Probe already green at level 10 — no production fixes expected.
- **Slices:** (1) dependency + neon include.
- **Done when:** `HOST_UID=$(id -u) HOST_GID=$(id -g) docker compose run --rm app php vendor/bin/phpstan analyse` exits 0 with deprecation rules enabled.
- **Decisions:** none (Housekeeping line deferred — no Housekeeping operation).
