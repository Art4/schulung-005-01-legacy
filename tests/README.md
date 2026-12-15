# Tests

PHPUnit layout for this repository. Create a folder only when the first test needs it.

| Folder | For |
|---|---|
| `tests/Unit/` | Classes following PSR-4 |
| `tests/Legacy/` | Functions, classes, or code under test that doesn't follow PSR-4 |
| `tests/Psr0/` | Code under test that follows PSR-0 |
| `tests/Integration/` | Real collaborators together (database, filesystem, multiple units), no test doubles |
| `tests/Functional/` | End-to-end, through the application's real entry points |
| `tests/Fakes/` | Test doubles (fakes, stubs, mocks): support code, not test cases themselves |
| `tests/Fixtures/` | Static test data (sample files, seed data): support code, not test cases themselves |

`Fakes/` and `Fixtures/` are not registered as PHPUnit testsuites: they hold support code, not test cases.

`composer.json` `autoload-dev`: PSR-4 for `tests/Unit/` (`Theater\Tests\Unit\` mirrors `Theater\` in `src/Theater/`), `psr-0` for `tests/Psr0/`, `classmap` for `tests/Legacy/` when those folders are in use.

Run the suite (Docker):

```bash
docker compose run --rm app php vendor/bin/phpunit --configuration phpunit.xml.dist
```