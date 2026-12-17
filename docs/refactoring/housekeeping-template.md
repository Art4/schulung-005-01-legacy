# Housekeeping

Rhythm: weekly

Recurring maintenance for this project. One Housekeeping ticket is always open, made from the tasks
below. Ideas for a refactoring are left on it as comments. A new task goes above the last one.

## Tasks

- Scan the Git history for committed secrets: the whole history the first time, afterwards the commits
  added since the previous Housekeeping ticket's scan. Note the commit scanned up to.
- Re-check the project's quality tooling: is every tool set up so far still in place and running, and is
  there a further one to set up? File a ticket for each gap.
- Audit the third-party dependencies for known vulnerabilities with `composer audit` and update each one
  with an advisory to a patched version.
- Run `composer update` and record the output.
- After `composer update`, check whether a newer PER-CS set exists than the one `.php-cs-fixer.dist.php`
  pins (`vendor/bin/php-cs-fixer list-sets`). If there is one, switch to it, measure, and mark each rule
  that newly reports findings as `false` with `Not yet:` and its file count — config only, no hand-edited PHP.
- Re-measure PHPMD metrics. For each metric rule whose peak is below its limit, lower the limit to that
  peak and update the comment (config only). After `composer update`, run PHPMD and handle rules a new
  version added to the sets in use.
- After any dependency update, re-run PHPStan and fix newly surfaced deprecation warnings in scope.
- Run Infection over the whole code (`docker compose run --rm -e XDEBUG_MODE=coverage app php vendor/bin/infection --configuration=infection.json5.dist`). Where both MSI scores lie above the minima in `infection.json5.dist`, raise `minMsi` and `minCoveredMsi` to the measured values (config only).
- Create the next Housekeeping ticket from this file, due one week from today.
