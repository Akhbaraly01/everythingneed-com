# Jobs — second-pass audit

- URL: `http://127.0.0.1:8000/jobs` (guest)
- Viewport: 1280x900

## Current state

- Renders: h1 "Jobs", bodyLen ~2,070 chars, 30 links, 12 buttons, 9 inputs. Nav link to `/dashboard` (guest redirect behavior — "EverythingNeed" logged-out; audit as guest). No page errors (auditor run `tmp_audit_jobs`).

## Verified this pass

- `GET /jobs` → 200.

## Benchmarks referenced (20+)

LinkedIn Jobs, Indeed, Glassdoor, Monster, ZipRecruiter, RemoteOK, We Work Remotely, Wellfound, FlexJobs, Fiverr, Upwork, Freelancer, Devex, ReliefWeb, Impact Pool, Scholarship Portal, Opportunities for Africans, After School Africa, Grants.gov, Youthop (mission brief Part 11.1).

## Remaining

- [ ] Job listing detail pages and application form verification (post-account audit).
