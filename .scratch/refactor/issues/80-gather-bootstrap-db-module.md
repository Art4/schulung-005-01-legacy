# Gather bootstrap db.php helpers into a Theater module

Status: ready-for-agent

Blocked by:

Search words: bootstrap db.php theaterDb q one schreibe Theater database helpers

Where: `src/bootstrap/db.php` — procedural helpers `theaterFile`, `theaterDb`, `q`, `one`, `schreibe`. Required from `public/index.php`, `database/seed.php`, and nearly every Integration test; `q` / `one` are called from dozens of `src/Theater/` files. Empty leftover directory `src/var/` remains after the runtime move to repo-root `var/`.

Problem: Persistence access is still a require’d script of globals beside the PSR-4 tree. After document-root layout, bootstrap is the last procedural island that every domain module and test must load by hand. A reader looking for how SQLite is opened or how writes are wrapped has to leave `Theater\` and open a side file of free functions.

Signal: Heat / leverage — evidence: `q(` appears in about 40 PHP files under `src`/`tests`/`public`/`templates` scope; `one(` in about 28; every Integration test that needs the DB `require_once`s this file. Timing after ticket 78 isolated bootstrap under `src/bootstrap/`. What the application does stays the same; only how helpers are named and loaded changes.

Continues: after ticket 78 (document-root / `var/` default).
