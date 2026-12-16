# Issue tracker: Local Markdown

Issues and specs for this repo live as markdown files in `.scratch/`.

## Conventions

- One feature per directory: `.scratch/<feature-slug>/`
- The spec is `.scratch/<feature-slug>/spec.md`
- Implementation issues are one file per ticket at `.scratch/<feature-slug>/issues/<NN>-<slug>.md`, numbered from `01`, never a single combined tickets file
- Triage state is recorded as a `Status:` line near the top of each issue file (see `triage-labels.md` for the role strings)
- Comments and conversation history append to the bottom of the file under a `## Comments` heading

## When a skill says "publish to the issue tracker"

Create a new file under `.scratch/<feature-slug>/` (creating the directory if needed).

## When a skill says "fetch the relevant ticket"

Read the file at the referenced path. The user will normally pass the path or the issue number directly.

## Wayfinding operations

Used by `/wayfinder`. The **map** is a file with one **child** file per ticket.

- **Map**: `.scratch/<effort>/map.md` (the Notes / Decisions-so-far / Fog body).
- **Child ticket**: `.scratch/<effort>/issues/NN-<slug>.md`, numbered from `01`, with the question in the body. A `Type:` line records the ticket type (`research`/`prototype`/`grilling`/`task`); a `Status:` line records `claimed`/`resolved`.
- **Blocking**: a `Blocked by: NN, NN` line near the top. A ticket is unblocked when every file it lists is `resolved`.
- **Frontier**: scan `.scratch/<effort>/issues/` for files that are open, unblocked, and unclaimed; first by number wins.
- **Claim**: set `Status: claimed` and save before any work.
- **Resolve**: append the answer under an `## Answer` heading, set `Status: resolved`, then append a context pointer (gist + link) to the map's Decisions-so-far in `map.md`.

## Refactoring operations

Used by `/continuous-refactoring-run`. Tickets live as markdown files in `.scratch/refactor/issues/`, one file
per ticket at `<NN>-<slug>.md`, numbered from `01`. A `Status:` line sits near the top, followed by a
`Blocked by:` line where something blocks the ticket; comments append under a `## Comments` heading at the
bottom.

- **Search**: `grep -rli "<word>" .scratch/refactor/issues/` searches title and text, open and closed together. The open ones are the files whose `Status:` is neither `done` nor `wontfix`.
- **Done**: `Status: done`; set the line to mark a ticket finished.
- **Merge requests**: none — no remote forge; everything stays local. The skill suite creates the branch, and after a green review merges it into the default branch itself (`git checkout <default> && git merge --ff-only <branch>` or an equivalent local merge), then deletes the feature branch. Nothing is handed over for a human merge.
- **Candidate**: every file in `.scratch/refactor/issues/`; the folder holds the skill suite's tickets alone.
- **Rejected**: `Status: wontfix`, the reason as the last entry under `## Comments`. Found again with **Search**.
- **Blocked by**: `Blocked by: <NN>, <NN>`. The ticket is unblocked when every file on that line is `Status: done`.
- **BC promise**: none — no code outside this repository relies on this one's public API. Observable business behaviour (domain rules in `docs/geschaeftsregeln.md` and the application's user-visible outcomes) must stay unchanged under refactoring; that is not a SemVer/API BC promise and does not call for Roave BC Check or `art4/rector-bc-library`.
- **Housekeeping**: the template is `docs/refactoring/housekeeping-template.md`. The next ticket is made as a new file `.scratch/refactor/issues/<NN>-housekeeping-<YYYY-MM-DD>.md` (next free `NN`): title `Housekeeping <YYYY-MM-DD>`, `Status: ready-for-agent`, a `Due: <YYYY-MM-DD>` line, a `Template: docs/refactoring/housekeeping-template.md` line, and the template's tasks as an unticked checklist. The open ones are listed with `grep -rli "Housekeeping" .scratch/refactor/issues/` narrowed to files whose `Status:` is neither `done` nor `wontfix`.
