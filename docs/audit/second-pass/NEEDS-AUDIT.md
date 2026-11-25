# NEEDS Audit — Second Pass

## Verified changes
- `NeedRequest::OPEN_STATUSES` excludes `pending`; privacy queue stays closed until admin publication.
- `NeedRequestController::store()` forces `visibility=review`; `duplicate()` and `transition('submit')` now reset to review; owner visibility switch blocked while review.
- `publicRequestData()` strips answers, schema snapshot, service/delivery requirements and selected_package in addition to prior PII fields.
- New migration changes `need_requests.visibility` default to `review`.
- Tests rewritten to publish via `Tests\TestCase::publishNeedRequest()` before offers; all Needs, AdminNeeds and WaveF suites pass.

## Remaining
- Approval notes / sanitized public copy fields are written inconsistently and lack a redaction UI.
- Some admin mutations (offer delete, task cancel/restore, expiry sweep) lack timeline events.
- `needs_admin`/`platform_ops` are moderators but not `isAdmin()` in customer-scoped endpoints; console path is authoritative.
