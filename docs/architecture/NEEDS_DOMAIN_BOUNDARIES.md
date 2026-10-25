# NEEDS Domain Boundaries — TODO 03

> **Updated 2026-10-22.** The original rows were a pre-implementation snapshot
> and still showed TODO-era gaps. The table below is reconciled with the
> shipped code; `NEEDS_TODO_REGISTER.md` and the verification report are the
> authoritative completion record.

Designed from the ACTUAL implementation. Every row names the owning
model/table/contract.

## Aggregates and ownership

| Responsibility | Owner (model / table) | Notes |
|---|---|---|
| Custom request | NeedRequest / need_requests | 17-status lifecycle; owner = user_id |
| Offer / quotation | NeedOffer / need_offers | provider_id + need_request_id; single accepted via acceptOffer (atomic) |
| Offer revisions | NeedOfferRevision / need_offer_revisions | Append-only per revision; standing NeedOffer carries latest terms; re-submit flips offered→negotiating |
| Request timeline | NeedRequestEvent / need_request_events | Append-only (from/to/action/note/actor) |
| Task post | TaskPost / task_posts | open/assigned/in_review/completed/cancelled; owner = created_by |
| Task application + evidence + payout | TaskApplication / task_applications | pending→approved→submitted→verified→paid; TKPAY-* |
| Taxonomy | NeedCategory / need_categories | No timestamps; sort_order + visibility flags |
| Predefined packages | NeedItem / need_items + deals landings | Catalog split with Product noted (TODO 09 reconciles) |
| Category form schemas | NeedCategory.form_schema + form_schema_version | Versioned, allowlisted 6 field types; answers validated + snapshotted on requests |
| Request attachments | need_requests.images/attachments (private paths) | `POST /api/needs/attachments` stores on the private disk; readers get signed URLs; owner/admin also receive raw sources for edit round-trips |
| Workroom files | NeedFile / need_files | Private disk, shared only with accepted parties, delete rules enforced |
| Messaging | Messaging module, request-linked threads (TODO 14) | No duplicate backend; threads reference need_request_id |
| Notifications | Notifications module on persisted events (TODO 14) | need_* event keys already emitted by transitions |
| Payments | Payments module via gateway contract (TODO 16) | NRPAY-* charge, NEEDPAYOUT-* release; no second engine |
| Reviews | Reviews module on completed engagements | Eligibility is owner + completed + once; provider response/reporting live in Reviews |
| Disputes | Dispute / disputes (Orders-owned table, needs-scoped rows) | need_request_id/task_id nullable; order flow untouched; arbitration split columns |
| Dispute evidence | DisputeEvidence (Orders entity) | Needs-scoped evidence rows; party-upload, reviewer-visible, closed-case lock |
| Fraud signals | FraudFlag / fraud_flags | Flag-only, human decide; never auto-punish |
| Bookings | NeedBooking / need_bookings | Slot + timezone + policy counter, provider-overlap lock, partial unique live booking per request |
| Milestones | NeedMilestone / need_milestones | Plan capped by agreed price; fund/release/refund idempotent escrow legs |
| Hourly billing | NeedTimesheet / need_timesheets | One entry/provider/day; owner approval; idempotent hourly payout |
| Matching output | NeedMatcher (computed, not persisted) | Eligibility-first + documented weights/reasons; intentionally no RequestMatch table |
| Provider profile/verification | NeedProviderProfile / need_provider_profiles | Draft→submitted→approved/rejected/suspended + trial stage; KYC state surfaced, never duplicated |
| Service areas/availability | NeedProviderProfile.category_ids/service_areas/is_available | Category + area filters, paused providers drop out of matching/directory, booking overlap guard |

## Canonical lifecycles (as implemented, pinned by tests)

**NeedRequest:** draft → pending → published → reviewing/offered/negotiating →
accepted → payment_pending → paid → in_progress → fulfilled → completed.
Terminal alternates: cancelled, rejected, expired, disputed → refunded.
Moderator-only: reject/expire/refund. Single state-machine owner:
NeedRequestController::transition (admin console delegates, never forks).

**NeedOffer:** pending → accepted/rejected/withdrawn. Accepted is terminal and
protected from admin delete.

**TaskPost:** open → assigned → in_review → completed (+cancelled/restore by
moderator). **TaskApplication:** pending → approved → submitted → verified →
paid.

## Ownership rules (server-enforced)

- Request: owner-only edit/cancel/pay/accept; provider-only start/fulfill;
  offers visible to owner + bidding providers only (strangers 403).
- Task: owner-only applications view + approve; worker-only submit on assigned
  application; admin treated as owner in applicationAction.
- Disputes: requester or assigned provider (needs), owner or assigned worker
  (tasks); exactly one context per row.
- Admin: role + granular permission gates on every /api/admin/needs endpoint;
  consequential writes record events/notes.

## Integration contracts (reuse, don't duplicate)

Payments → Core PaymentGatewayInterface (charge/refund, idempotency keys).
Messaging → Messaging module threads. Notifications → persisted-event keys.
Media → Upload module (signed URLs, no enumeration). Audit → AuditLog
middleware + need_request_events. Scheduler → needs:expire-past-deadline daily.

## Deliberate design choices (not gaps)

- Matching output is computed per request, never persisted: recommendations
  stay explainable and cannot go stale.
- Availability is a boolean + real bookings, not a separate availability
  calendar; scheduling conflicts are enforced by the row-locked booking guard.
- Request uploads are path-addressed on the private disk; no NeedAttachment
  entity is needed because paths live on the request row and signed URLs are
  minted on read.
- Legacy public `/api/upload` remains for non-sensitive imagery; request
  evidence, workroom files, and dispute evidence use private/signed storage.

## Closed TODO-era gaps

05 form schemas · 08 provider verification/areas · 09 listing moderation
states · 11 ranking · 12 offer revisions + shortlisting · 13 booking locks +
cancellation windows · 14 thread/notification hardening · 16 webhook/recon
proof · 17 review eligibility + dispute evidence · P4 milestone ledger +
timesheets + arbitration · 18 provider saves/invite directory · 24 signed
private attachments + pg_trgm + UTC TZ pin.
