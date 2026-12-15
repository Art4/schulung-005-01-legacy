# Introduce .editorconfig

Status: done
Blocked by:

Search words: .editorconfig, EditorConfig

Write down basic formatting conventions (indentation, charset, line endings) once, for every editor, before a language-specific style tool adds its rules.

**Merge request will contain:** a default `.editorconfig` at the repo root with one language-neutral `[*]` section and no per-language stanza.

## Comments

### Plan

What changes and where
- Add `.editorconfig` at the repository root (missing today).

Slices
1. Create `.editorconfig` with the suite default: `root = true`, one `[*]` section (utf-8, lf, final newline, trim trailing whitespace, indent space/4). No per-language stanzas.

Done when
- `.editorconfig` exists at the repo root with that content (presence check).

Decisions
- none

### Merged

Branch `refactor/02-editorconfig` merged into `main` as `92f05c0` (local ff-only). `.editorconfig` present at repo root.
