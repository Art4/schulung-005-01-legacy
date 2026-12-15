# Introduce Rector: PHP Set

Status: ready-for-agent
Blocked by: 05, 07

Search words: Rector: PHP Set, Rector

Adopt Rector with its PHP-version rule set up to the project's declared PHP floor (`^8.5`), so safe mechanical upgrades and later Rector sets (dead code, code quality, type coverage) have a gate. Rector runs after PHPStan and PHP CS Fixer are in place.

**Merge request will contain:** `rector/rector` as a dev dependency, `rector.php` configuring the PHP set up to PHP 8.5, and one merge request per PHP version level applying Rector's changes while keeping PHPStan green via baseline shrinking. Does not change `require.php` or `config.platform.php`.