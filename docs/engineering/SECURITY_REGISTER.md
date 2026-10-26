# Security Register (living)

Scope: EverythingNeed application security and privacy, with emphasis on
Needs, Healthcare, Learning, Home, media, payments, and admin surfaces.
Evidence links point to tests or code; a mitigation is not accepted merely
because it is described here.

| ID | Risk | Severity | Current mitigation | Verification | Remaining exposure |
|---|---|---|---|---|---|
| SEC-101 | Mobile drawer could drop/lose keyboard focus behind a modal | Medium | Modal dialog with initial focus, Tab/Shift+Tab trap, focus return to trigger, Escape/backdrop close, body scroll lock | `e2e/marketplace-header.spec.ts` 8/8 (2026-10-23) | None known; re-test when drawer markup changes |
| SEC-102 | Private request attachments could be enumerated or forged | High | Private disk, owner-scoped path validation, signed 30-min reads, forged/traversing refs rejected | `NeedPrivateAttachmentsTest` 4/4 | None known; monitor storage URL leakage in logs |
| SEC-103 | Workroom files could leak to pending bidders/strangers | High | Party-only gate, signed 15-min URLs, uploader/owner/mod delete | `WorkroomTest` 6/6 | None known |
| SEC-104 | Provider directory could expose suspended providers or allow self-saves | Medium | Approved-only listing, suspended hidden, paused resolvable, self-save 422 | `NeedProviderDirectoryTest` 6/6 | None known |
| SEC-105 | Competing offers visible to non-owners | High | `show` filters offers to caller; full offer list owner/admin only | `NeedRequestWorkflowTest` | None known |
| SEC-106 | Financial replay/double credit | Critical | Row locks, idempotency keys, immutable ledger, webhook dedupe | `NeedPaymentSyncTest`, `NeedPayoutTest`, `NeedMilestoneEscrowTest` | Live-gateway paths unverified externally |
| SEC-107 | Missing payment credentials could simulate success | Critical | Mock/manual only; production gateways fail closed when unconfigured | Existing payment/config tests | Live credentials absent by design |
| SEC-108 | Unsupported video hosts could be embedded or bypass DRM | Medium | Server allowlist + provider-specific embeds; unsupported hosts render notice + official link | `video.test.ts`, `LearnFeedV2Test`, `playback.spec.ts` | Provider terms can change; re-audit when adding hosts |
| SEC-109 | Admin mutation without permission/audit | Critical | Permission middleware + backend checks + audit middleware | Swept 2026-10-25: 0 ungated admin routes (read+write, api+web); every gate token ∈ catalog; every can:-ability delegates to catalog permissions; real-bearer mutations write audit rows — `AuthorizationCoverageTest` 7/7, `AuditMiddlewareTest` 6/6, `ObjectLevelAuthzProbeTest` 5/5 | `ADMIN-001A` VERIFIED / `SEC-003` VERIFIED |
| SEC-110 | Proxy/center staff could see patient records outside their scope | Critical | Patient/provider/center/appointment scoping | Healthcare hardening suites + cycle 004/007 verification (availability engine committed in `8e74e79`; owner-or-admin object scoping pinned by `ObjectLevelAuthzProbeTest` + `ProviderAvailabilityEngineTest`) | RESOLVED (was: engine uncommitted) |
| SEC-111 | Turnstile missing secret accepts unverified logins | High | Fails closed with 503 when required and unprovisioned | `BotDefenceTest` | Production keys still missing (external blocker) |
| SEC-112 | Secrets or private records in logs/reports | High | No secrets included in these artifacts; storage paths only | Inspection | Continue review of error/exception logging |
| SEC-113 | Path traversal in media/download endpoints | High | `..` rejection, disk/path validation, signed stream controller | `NeedPrivateAttachmentsTest`, `WorkroomTest` | Re-test any new upload endpoint |
| SEC-114 | Dependency vulnerabilities | Medium | Prior composer/npm audit clean except Tailwind-chain advisory | Re-run 2026-10-25: composer **clean** after symfony/yaml 8.1.0→8.1.9 (CVE-2026-109413 fixed); npm highs fixed via non-breaking `npm audit fix`; prod residue = documented Tailwind-chain 3 moderate (fix = breaking Tailwind v4); dev vitest chain accepted | RESOLVED pending Tailwind v4 (tracked external) |
| SEC-115 | Concurrent booking of one slot | High | Transactions + row locks/unique constraints; availability engine adds rules | Existing booking suites + `WaveKHealthcareTest` double-book race (DB rejects even if the check races) — green in the 2026-10-25 full-tree regression | RESOLVED (was: engine uncommitted) |
| SEC-116 | KYC document number could be exposed to the subject or in a response | High | AES-256-GCM at rest, decrypt-then-mask on read; API returns `document_number_masked` only (no raw number, no document paths, no reviewer id) | Cycle 011 e2e: raw number absent from the rendered DOM **and** from the API body, masked value present (15/15); `WaveIWalletKycTest` (kyc show is redacted) | Server accepts a submission with no document file (`KYC-002`, product decision pending) |
| SEC-117 | A client could bind a ride to an arbitrary driver | Medium | `vehicle_id` is resolved server-side against an **available** driver row; unknown/unavailable ids are refused with 422 and no ride is created; `acceptRide` refuses a ride booked for another driver (409) | Cycle 011 `RideVehicleSelectionTest` 5/5 (binding, 422 paths, accept guard) | Driver dispatch feed still missing (`RIDE-002`) |
| SEC-118 | A failed or replayed payment could be reported as paid (false money movement) | High | The server records the attempt outcome and only reports `succeeded` after the gateway confirms it; the client renders "Order Placed & Paid" **only** for a confirmed success; a failed attempt that moved no money is re-attempted on the same payment row under the same idempotency key (no second wallet debit, the amount is pinned to the original) | Cycle 012 `PaymentRetryAfterFailureTest` 4/4 (failure recorded, retry settles the same row, retry cannot charge more, the endpoint answers a failure with 422); e2e checkout journey 3/3 asserts the API order is `paid` and the cart is empty | The wallet→gateway sandbox passthrough on an empty wallet is intentional today (`PAY-006`) |
| SEC-119 | Inactive providers could be browsed/ordered by the public, and a suspended account could keep ordering | Medium | Inactive restaurants and their menus answer 404 for the public (the owner and the food admins keep access); the food API groups carry `EnsureAccountActive`; a scheduled order outside the allowed window is refused (≥1 h, ≤7 d) | Cycle 012 `FoodOrderJourneyTest` 7/7 (inactive restaurant hidden from the public but visible to the owner, suspended account 403, slot bounds, ownership 404) | The second food order endpoint (`POST /api/restaurants/{id}/order`) still needs the same hardening (`FOOD-010`) |

## Standing rules

- Every new endpoint: authentication → authorization/ownership → validation →
  transaction where multi-row → audit for sensitive mutation.
- Never log tokens, passwords, payment secrets, full health notes, or private
  file contents.
- Private media is streamed through signed, expiring URLs; never public disk.
- Payment success is server-confirmed; client callbacks cannot mint state.
