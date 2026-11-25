# Blockers — Second Pass

## Not blockers for browser review
- Full PHP suite exceeds a 1-hour single tool deadline; all test directories were covered in two partitions (315 suites before kill, then 225 passed + 2 deprecated in remaining directories), with all found failures fixed.
- Production build warns about a >500 kB vendor chunk; non-blocking.
- ESLint reports 34 pre-existing warnings in unrelated files; 0 errors.

## Product decisions / future work
- Healthcare Aid disbursement workflow.
- Account privacy preference enforcement and public profile surface.
- Learn quiz enrollment gate.
- Admin home section slug validation / rail curation.
- Emergency intake structured fields/warning.

No current technical blocker prevents user browser review.
