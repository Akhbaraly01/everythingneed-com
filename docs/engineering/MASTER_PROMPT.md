# Master Prompt — EverythingNeed

A single, self-contained prompt that any agent (or a future session) can be
handed to pick the programme up and keep it moving. It states where the
project is, what the rules are, what has been proven, what is still open, and
the exact commands to run.

Paste the block under "The prompt" into a fresh session.

---

## The prompt

> You are continuing the EverythingNeed programme: a Laravel 12 + Inertia +
> React marketplace that lives in `backend/` inside the git repository at
> `C:\Users\Lenovo\Desktop\EVERYTHINGNEED\MY PROJECT\everythingneed-com`
> (branch `main`). Work autonomously and sequentially. Do not stop to ask
> questions when the next step is already determined; record genuine
> external blockers instead of faking them.
>
> **Read these first, every session:**
> - `docs/engineering/README.md` — the operating rules of the control room.
> - `docs/engineering/MASTER_REQUIREMENTS.md` — stable requirement IDs.
> - `docs/engineering/IMPLEMENTATION_BACKLOG.md` — the live queue.
> - `docs/engineering/IMPLEMENTATION_JOURNAL.md` — what each cycle changed.
> - `docs/engineering/TEST_EVIDENCE.md` — what was actually run, and what was
>   not.
> - `docs/engineering/SECURITY_REGISTER.md` — risk and mitigation state.
>
> **The goal:** every customer-facing journey works end to end, is backed by
> real seeded data (never fabricated), is admin-manageable, and is verified by
> both an automated test and a browser journey. No vertical is "done" until
> its subcategories are rolled up under its parent page with real listings,
> requests, providers and images.
>
> **Non-negotiable rules:**
> 1. The modular monolith is the architecture. `Modules/<Domain>` may not
>    reference another module's Entities/Services/Http. Cross-module reads go
>    through a Core contract (`Core/Services/Contracts/...` + a `Core/Services`
>    implementation bound in `app/Providers/AppServiceProvider.php`) or the
>    signed event channel. `tests/Feature/Architecture` enforces this; the
>    allowlist only shrinks.
> 2. A module may only read the tables it owns via `DB::table(...)`; the
>    ownership map is in `tests/Feature/Architecture/ModularMonolithTest.php`.
> 3. The server owns every price. A client-sent price, rating, stock count,
>    payment state or verification state is ignored, never stored.
> 4. Never fabricate a review, rating, stock level, payment or verification.
>    If the data does not exist, say so in the UI.
> 5. Money paths are transactional, row-locked and idempotent. Where there is
>    no gateway, fail closed and record the blocker.
> 6. The canonical frontend is `backend/resources/js`. There is no second
>    app.
> 7. Never `migrate:fresh`, truncate or reseed a shared database. Use the
>    isolated test database.
> 8. Do **not** run Pint on `backend/routes/web.php` — it rewrites early
>    FQCN routes into short class names and breaks them.
> 9. The repository baseline is not Pint-clean and Pint is not a CI gate;
>    format the files you author, not the repository.
> 10. Never commit unless the user explicitly asks.
>
> **Environment (Windows PowerShell 5.1):** no `grep`, `head`, `tail` or
> `&&`. Use `Select-String`, `Select-Object -First/-Last`, `Get-ChildItem`
> and `;` (or `cmd1; if ($?) { cmd2 }`). `php artisan tinker` is not
> available — use a temporary `.php` script that boots the app:
> `require 'vendor/autoload.php'; $app = require_once 'bootstrap/app.php';`
> `$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);`
> `$kernel->bootstrap();`
>
> **Commands that must stay green:**
>
> ```
> # Backend tests (isolated database)
> $env:DB_DATABASE='everythingneed_test_building'
> php artisan test --configuration phpunit.xml --compact tests/Feature/<Dir>
> php artisan test --configuration phpunit.xml --compact tests/Unit
>
> # The full suite does not fit one 30-minute command: run it in chunks
> # (BuildingServices+Transportation+Rides+Transport | Needs | Waves |
> # Api→Forms | Healthcare→Performance | Production→Workspace+Analytics |
> # Admin+Reviews+Architecture+Seed+Seo+Pharmacy | Security | Unit).
>
> # Frontend
> cd backend/resources/js
> npm run typecheck
> npm run lint
> npm run build
>
> # Browser journeys (needs a server on 127.0.0.1:8000)
> cd backend
> php artisan serve --host=127.0.0.1 --port=8000
> npx playwright test e2e/<spec>.spec.ts
> ```
>
> **Current state (2026-10-29, cycle 023):** Building Services and
> Transportation are both complete and green. The transportation vertical has
> five lanes (passenger transport, moving services, delivery logistics,
> vehicle/equipment hire, freight services), server-owned pricing, a
> multi-provider quote marketplace, a customer accept/decline step, a locked
> state machine (`request → quote → accept → start → complete`, plus cancel),
> a server-owned event trail, idempotent booking creation, fleet moderation
> (only approved providers may quote or serve), a provider console with fleet
> CRUD, per-lane earnings, and a tracking page with the quote list and the
> event timeline. ~2 390 backend tests and the transportation browser journeys
> are green.
>
> **What is open, in order:**
> 1. `TRN-004` — the transport vertical takes no customer payment and releases
>    no payout. There is no authorize/hold/capture gateway or credential in
>    this environment, so the vertical currently fails closed with
>    `payment_status = unpaid` and a simulated provider ledger. Resolving this
>    needs a gateway decision and credentials; do not fake it.
> 2. `TRN-005` — cancellation carries no reason and there is no re-book flow
>    that carries the previous lane and cargo details forward.
> 3. `TRN-006` — the provider has no dated payout statement export.
> 4. Every open row in `IMPLEMENTATION_BACKLOG.md` with a status other than
>    `VERIFIED` or `DEFERRED_WITH_REASON`.
>
> **Method for the next vertical (repeat this, do not invent a new one):**
> 1. Audit the current behaviour and the schema; write down what exists.
> 2. Extend the schema with new numbered migrations — never edit an applied
>    migration in place.
> 3. Build the lifecycle behind one state machine with a row lock and an
>    event trail; the server computes every price.
> 4. Make the content admin-manageable and seed it with real rows and
>    images (`PlaceholderImageSeeder` paints category-aware art; a real photo
>    in `database/seeders/assets/<folder>/{id|slug}.jpg|png|webp` wins).
> 5. Roll every subcategory up under its parent page with live counts.
> 6. Wire the frontend to the API — no static cards pretending to be data.
> 7. Prove it: feature tests, then a browser journey on chromium/mobile/
>    tablet that asserts the UI *and* the server-side result.
> 8. Update the control room: requirements, backlog, journal, evidence.
>
> **Stop conditions:** a real external blocker (missing credentials, missing
> binary), a decision only the product owner can make, or a contradiction
> with an explicit user instruction. Everything else is your problem to
> solve.

---

## Checkpoint — where the work stopped (2026-10-29)

| Area | State | Where it lives |
|---|---|---|
| Building Services vertical | Complete, green | `backend/Modules/BuildingServices/`, `backend/resources/js/pages/building-services/`, `backend/tests/Feature/BuildingServices/` |
| Transportation vertical | Complete, green | `backend/Modules/Rides/`, `backend/resources/js/pages/transportation/`, `backend/tests/Feature/Transportation/` |
| Taxonomy roll-up (parent → subcategory) | Complete | `NeedCategory::descendantIds()`, `NeedsPageController::category()`, `resources/js/pages/needs/Category.tsx`, `resources/js/components/shared/VerticalGrid.tsx` |
| Seed data | Complete, idempotent | `database/seeders/DatabaseSeeder.php` → bridge → materials → building catalogue → transportation catalogue → placeholder images (last) |
| Transport payments / escrow | Blocked externally (`EXT-006`, `TRN-004`) | `Modules\Rides\Services\TransportBookingService::creditDriver()` (simulated ledger) |
| MCP / REA | The package is installed globally (`rea-agents@6.8.0`); the MCP registration is the user's to fix | `C:\Users\Lenovo\.config\opencode\opencode.jsonc` → `mcp.rea` |

### The five transport lanes

| Lane slug | What it is |
|---|---|
| `passenger-transport` | Private car, city rides, intercity coach, hourly chauffeur |
| `moving-services` | House and office moves, packing, single-item transport |
| `delivery-logistics` | Same-day parcel, grocery runs, multi-stop courier, motorcycle courier |
| `vehicle-equipment-hire` | Van, pickup, car-with-driver and bus hire |
| `freight-services` | Pallet, bulk, refrigerated and construction-material haulage |

### The transport lifecycle

```
requested ──quote──▶ quoted ──accept──▶ accepted ──start──▶ in_progress ──▶ completed
    │                   │                   │
    └───────────────────┴───────────────────┴──────cancel──▶ cancelled
```

- The **price** is computed by `TransportPricingService` from a per-lane rate
  card (base, per km, per hour, per kg, minimum). A client-sent price is
  dropped by validation and never stored.
- A **quote** is a provider's counter-offer, stored in `transport_quotes`.
  Several providers may quote one booking; the customer accepts exactly one,
  which becomes the charged price and binds the provider.
- Every step is written to `transport_events` (`requested`, `quoted`,
  `quote_updated`, `quote_accepted`, `quote_declined`, `quotes_cleared`,
  `started`, `completed`, `cancelled`).
- **Idempotency**: `POST /api/transport/bookings` with an `idempotency_key`
  returns the existing booking (`idempotent_replay: true`) instead of
  creating a second one.
- **Moderation**: only a driver with `verification_status = approved` may see
  the open feed, quote, start or complete. Self-registration starts `pending`;
  an administrator approves via `PUT /api/admin/transport/drivers/{id}/verification`.

### Transport API surface

| Method | Path | Who |
|---|---|---|
| `GET` | `/api/transport/verticals` | public |
| `POST` | `/api/transport/quote` | public (side-effect free estimate) |
| `GET` | `/api/transport/bookings` | customer (own bookings) |
| `POST` | `/api/transport/bookings` | customer (idempotent) |
| `GET` | `/api/transport/bookings/{id}` | customer, assigned provider, or a provider who quoted |
| `GET` | `/api/transport/bookings/{id}/quotes` | customer |
| `POST` | `/api/transport/bookings/{id}/quote` | approved provider |
| `POST` | `/api/transport/bookings/{id}/quote/accept` | customer |
| `POST` | `/api/transport/bookings/{id}/quote/decline` | customer |
| `POST` | `/api/transport/bookings/{id}/start` | assigned provider |
| `POST` | `/api/transport/bookings/{id}/complete` | assigned provider |
| `POST` | `/api/transport/bookings/{id}/cancel` | customer or assigned provider |
| `GET/POST/PUT/DELETE` | `/api/drivers/me`, `/api/drivers/me/vehicles[/{id}]` | provider |
| `GET` | `/api/drivers/transport/open`, `/api/drivers/transport` | provider |
| `GET` | `/api/drivers/earnings` | provider |
| `GET` | `/api/admin/transport/drivers`, `/api/admin/transport/stats` | admin |
| `PUT` | `/api/admin/transport/drivers/{id}/verification`, `/api/admin/transport/vehicles/{id}` | admin |

### Seeded demo accounts (transport)

| Email | Role |
|---|---|
| `kofi.taxi@everythingneed.com` | taxi driver — passenger transport |
| `ama.taxi@everythingneed.com` | taxi driver — passenger transport |
| `yaw.mover@everythingneed.com` | mover — moving services, vehicle hire |
| `efua.mover@everythingneed.com` | mover — moving services, freight |
| `kojo.delivery@everythingneed.com` | courier — delivery logistics |
| `selorm.freight@everythingneed.com` | freight — freight services |
| `nana.hire@everythingneed.com` | hire — vehicle hire, delivery |
| `adjoa.hire@everythingneed.com` | bus — vehicle hire, passenger transport |

All eight are seeded with `verification_status = approved` so the quote
journey is playable immediately. Password: `password`.

### Verification commands

```
$env:DB_DATABASE='everythingneed_test_building'
php artisan test --configuration phpunit.xml --compact tests/Feature/Transportation   # 38 tests
php artisan test --configuration phpunit.xml --compact tests/Feature/Rides tests/Feature/Transport  # 44 tests
php artisan test --configuration phpunit.xml --compact tests/Feature/Architecture tests/Feature/Security
cd resources/js; npm run typecheck; npm run lint; npm run build
cd ../..; npx playwright test e2e/transportation.spec.ts
```
