## Runtime

The app runs only in Docker. Do not install or invoke PHP, Composer, or other app runtimes on the host.

- Start: `bin/run` → `http://localhost:8300` (detached; builds as needed)
- Stop: `bin/stop`
- Seed / reset DB: `bin/seed` (supports `--reset`, `--wochen=1..104`)

Wrappers set `HOST_UID`/`HOST_GID` so container processes match the caller and `src/var/` stays writable without root-owned files.

## Git workflow

There is no remote forge. Agents create feature branches themselves, land the work with a local merge into the default branch (`git checkout main && git merge --ff-only <branch>` or equivalent), and delete the feature branch afterward. Do not hand a prepared branch to a human for merging, and do not push.

Reviews are done by agents. Prefer **larger merge units** when rolling out tooling (e.g. several Rector PHP set levels, multiple CS Fixer rules, or a PHPStan level plus its empty baseline in one branch) as long as Docker checks stay green and the diff stays reviewable by an agent. Do not split purely for human-sized steps.

## Continuous refactoring Driver

When `/continuous-refactoring` (the Driver) runs on this repo, unless the call overrides it:

- **Cadence:** none — no pause between rounds (`ohne Kadenz` / `no pause`).
- **Merge:** `merge` — after a green agent review, merge locally into the default branch yourself; do not leave merges for a human.

## Refactoring constraints

- **No external BC promise.** Recorded as `none` in `docs/agents/issue-tracker.md`. Do not set up Roave Backward Compatibility Check, `art4/rector-bc-library`, or similar API/SemVer BC tooling.
- **Business logic must not change.** Refactors keep observable behaviour and the rules in `docs/geschaeftsregeln.md`. Behaviour changes are feature/bug work, not refactoring tickets.

## Agent skills

### Issue tracker

Issues live as local markdown under `.scratch/`. See `docs/agents/issue-tracker.md`.

### Triage labels

Default triage vocabulary (`needs-triage`, `needs-info`, `ready-for-agent`, `ready-for-human`, `wontfix`). See `docs/agents/triage-labels.md`.

### Domain docs

single-context. See `docs/agents/domain.md`.
