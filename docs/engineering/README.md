# Engineering Control Room

Persistent, resumable engineering memory for the EverythingNeed programme.
These files are the handoff contract between execution sessions: read them
before planning, update them after every verified cycle.

| Artifact | Purpose |
|---|---|
| `MASTER_REQUIREMENTS.md` | Stable requirement IDs and acceptance criteria |
| `MASTER_PROMPT.md` | The single self-contained prompt that resumes the programme, plus the current checkpoint |
| `IMPLEMENTATION_BACKLOG.md` | Live task queue with mandatory status vocabulary |
| `IMPLEMENTATION_JOURNAL.md` | What each cycle changed, tested, and left open |
| `TEST_EVIDENCE.md` | Exact commands and outcomes; distinguishes runtime vs static |
| `SECURITY_REGISTER.md` | Security risks, mitigation state, remaining exposure |
| `FEATURE_CATALOG.md` | Domain inventory and pointer to the full generated catalog |

Authoritative supporting documents that predate this directory:

- `docs/product/EVERYTHINGNEED_FEATURE_CATALOG.md` (1902 route-derived features)
- `docs/product/EVERYTHINGNEED_PAGE_IMPLEMENTATION_MATRIX.md`
- `docs/product/PRIORITIZED_BACKLOG.md`
- `docs/implementation/MASTER_GAP_REGISTER.md`
- `docs/testing/NEEDS_VERIFICATION_REPORT.md`
- `docs/architecture/NEEDS_DOMAIN_BOUNDARIES.md`
- `docs/security/NEEDS_THREAT_MODEL.md`

## Operating rules

1. Preserve the modular monolith, canonical frontend (`backend/resources/js`),
   routes, migrations, permission identifiers, and existing data.
2. A task is never `VERIFIED` from code inspection alone. It needs the
   relevant automated test, and browser evidence for user-facing flows.
3. Concurrent sessions may hold uncommitted work. Diff before editing a file
   you did not change; never revert another agent's work.
4. Never run `migrate:fresh`, truncate, or reseed against a shared or
   production database. Use the isolated test database documented in
   `TEST_EVIDENCE.md`.
5. Finishing a plan creates the next plan. Do not stop at a green build while
   a known high-priority gap remains.
6. External blockers are recorded, never faked.
