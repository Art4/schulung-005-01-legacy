## Runtime

The app runs only in Docker. Do not install or invoke PHP, Composer, or other app runtimes on the host.

- Start: `bin/run` → `http://localhost:8300` (detached; builds as needed)
- Stop: `bin/stop`
- Seed / reset DB: `bin/seed` (supports `--reset`, `--wochen=1..104`)

Wrappers set `HOST_UID`/`HOST_GID` so container processes match the caller and `src/var/` stays writable without root-owned files.

## Agent skills

### Issue tracker

Issues live as local markdown under `.scratch/`. See `docs/agents/issue-tracker.md`.

### Triage labels

Default triage vocabulary (`needs-triage`, `needs-info`, `ready-for-agent`, `ready-for-human`, `wontfix`). See `docs/agents/triage-labels.md`.

### Domain docs

single-context. See `docs/agents/domain.md`.
