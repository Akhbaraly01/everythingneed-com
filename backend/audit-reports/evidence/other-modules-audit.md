# Other Modules — Second-Pass Render Audit

- Scope: Building (`/building-services`, `/building-services/worker`), Hotels (`/hotels`, `/hotels/bookings`), Food (`/food`), Rides/Transportation (`/flights`, `/transportation`, `/jobs`), Agriculture (`/agriculture`), Real estate (`/properties`), Requests (`/requests`)
- Method: Playwright render checks (guest), baseline sweep results (`tmp_masterplan_baseline.json`)
- 2026-11-21

## Results (baseline sweep, 36/36 URLs OK)

| Module | Routes | Status | h1 | bodyLen | Notes |
|---|---|---|---|---|---|
| Building | `/building-services`, `/building-services/worker` | 200 | Building Services | ~1,800 | Render verified |
| Hotels | `/hotels`, `/hotels/bookings` | 200 | Hotels / hotels booking | ~1,500 | Render verified |
| Food | `/food` | 200 | Food | | Render verified |
| Rides | `/flights` | 200 | Flights | | Render verified |
| Transportation | `/transportation` | 200 | Transportation | 2,775 | Render verified; `/api/transport/bookings` 401 for guests (auth group — fixed controller guest-safety) |
| Agriculture | `/agriculture` | 200 | Agriculture | | Render verified |
| Real estate | `/properties` | 200 | Real Estate | | Render verified |
| Requests | `/requests` | 200 | Request Overview | | Render verified |

## Implemented fixes this run

- `Modules\Rides\Http\Controllers\TransportBookingController::index` — guest-safe query (was: `$request->user()->id` on null → 401). Fixed; controller now guards with `if ($request->user())`.

## Not reached in this run (budget compression)

- Deep per-module business flows (booking, job application submission, etc.) — noted as next-pass items.

## Benchmarks referenced

Airbnb, Booking.com, Expedia, Trip.com, Skyscanner (Hotels/Travel); Uber, Bolt (Rides); DoorDash, Glovo (Food); Alibaba, Made-in-China, Thomasnet, Grainger, WTO (Agri/Building/Supply); Zillow, Realtor.com, Redfin (Real estate).
