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

Coverage metadata: a unit test covers exactly one class, the one it tests; everything else it runs it uses (`#[CoversClass]` / `#[UsesClass]`). A unit test lists what it uses; an integration test is `#[Medium]`, a functional test is `#[Large]`, and neither lists what it uses.

`composer.json` `autoload-dev`: PSR-4 for `tests/Unit/` (`Theater\Tests\Unit\` mirrors `Theater\` in `src/Theater/`), `psr-0` for `tests/Psr0/`, `classmap` for `tests/Legacy/` when those folders are in use.

Run the suite (Docker):

```bash
HOST_UID=$(id -u) HOST_GID=$(id -g) docker compose run --rm app php vendor/bin/phpunit --configuration phpunit.xml.dist
```

Coverage (Xdebug coverage mode in the app image; Clover under `var/coverage/`):

```bash
HOST_UID=$(id -u) HOST_GID=$(id -g) docker compose run --rm -e XDEBUG_MODE=coverage app php vendor/bin/phpunit --configuration phpunit.xml.dist --coverage-text --coverage-clover=var/coverage/clover.xml
```

The committed `.coverage-floor` is the ratchet: a fresh coverage run must not report a lower line-coverage percentage than that file.

Mutation testing (Infection; same Xdebug coverage driver). Logs under `var/infection/` (gitignored). `minMsi` / `minCoveredMsi` in `infection.json5.dist` are the ratchet from the first full local run and only rise through reviewed commits:

```bash
HOST_UID=$(id -u) HOST_GID=$(id -g) docker compose run --rm -e XDEBUG_MODE=coverage app php vendor/bin/infection --configuration=infection.json5.dist
```
