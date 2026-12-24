# Issue tracker: Local Markdown (`docs/prd/`)

Specs and tickets live as markdown files in `docs/prd/`, which is gitignored. The GitHub repo is public: never publish specs or tickets to GitHub Issues, and never force-add `docs/prd/` to git.

## Conventions

- **Spec (PRD)**: `docs/prd/feature/<NN>-<slug>.md`, using the next number not used in `docs/prd/feature/`, `docs/prd/feature/done/` or `PRD-LIST.md`
- **Index**: update `docs/prd/PRD-LIST.md` whenever a spec is added, moved, or changes status
- **Finished spec**: move it to `docs/prd/feature/done/`. If it gets a new change request, move it back to `docs/prd/feature/`
- **Tickets**: one file each at `docs/prd/issues/<NN>-<slug>/<MM>-<ticket-slug>.md`, where `<NN>-<slug>` matches the spec and `<MM>` starts from `01`. Work without a spec uses `docs/prd/issues/<slug>/`
- **Ticket header**: `Status:` (see `triage-labels.md`), `Spec:` (path, if any), `Blocked by: MM, MM` (if any)
- **Closing a ticket**: set `Status: done`, or `Status: wontfix` with the reason under `## Comments`
- **Comments**: append under `## Comments` at the bottom of the file

## When a skill says "publish to the issue tracker"

Create a spec in `docs/prd/feature/` or a ticket in `docs/prd/issues/`, creating the directory if needed.

## When a skill says "fetch the relevant ticket"

Read the file at the referenced path. For a bare PRD number, look it up in `docs/prd/PRD-LIST.md`.

## Wayfinding operations

Used by `/wayfinder`. The **map** is a file with one **child** file per ticket.

- **Map**: `docs/prd/issues/<effort>/map.md` (Notes / Decisions-so-far / Fog)
- **Child ticket**: `docs/prd/issues/<effort>/<MM>-<slug>.md`, with the question in the body, a `Type:` line (`research`/`prototype`/`grilling`/`task`) and a `Status:` line (`open`/`claimed`/`resolved`)
- **Blocking**: a `Blocked by: MM, MM` line. Unblocked when every listed ticket is `resolved`
- **Frontier**: open, unblocked, unclaimed tickets; lowest number wins
- **Claim**: set `Status: claimed` and save before any work
- **Resolve**: append the answer under `## Answer`, set `Status: resolved`, then add a gist + link under `## Decisions so far` in `map.md`
