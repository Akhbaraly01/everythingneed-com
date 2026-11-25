# Jobs Audit — Second Pass

- Fixed duplicate application race with a PostgreSQL partial unique index on `(job_post_id, user_id) WHERE deleted_at IS NULL` and 23505 handling → 409.
- Added validation for `cover_letter` (max 10000) and `resume_url` (string max 2048).
- Existing employer verification, listing moderation, applications and admin reports covered by Jobs suites.
- Regression: `tests/Feature/Jobs`, `Inventory`, `Merchant`, `WaveC` → 88 passed (507 assertions).

Status: PARTIAL (external application confirmation still not claimed as success).
