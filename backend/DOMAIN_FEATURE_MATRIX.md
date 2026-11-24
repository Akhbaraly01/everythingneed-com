# Domain Feature Matrix — EverythingNeed

Statuses: NOT STARTED | IN PROGRESS | IMPLEMENTED — UNVERIFIED | VERIFIED | BLOCKED | NOT APPLICABLE — WITH REASON

| Domain | Subdomain | Customer pages | Provider/vendor dashboard | Admin dashboard | Transaction model | Status |
|--------|-----------|----------------|---------------------------|-----------------|-------------------|--------|
| Needs | Request Your Need | /needs/create (Request.tsx) | — | — | Request/offer | IMPLEMENTED — UNVERIFIED |
| Needs | Category browse | /needs, /needs/{slug} | — | — | — | IMPLEMENTED — UNVERIFIED |
| Building Services | Providers directory | /building-services/workers | /building-services/worker/jobs | admin/building-services/workers | Direct booking | IMPLEMENTED — UNVERIFIED |
| Building Services | Trades | /building-services/trades | — | — | Direct booking | IMPLEMENTED — UNVERIFIED |
| Building Services | Renovation & Repair | /building-services/renovation | — | — | Booking or quote | IMPLEMENTED — UNVERIFIED |
| Building Services | Interior & Exterior | /building-services/interior-exterior | — | — | Booking or quote | IMPLEMENTED — UNVERIFIED |
| Building Services | Property Inspection | /building-services/property-inspection | — | — | Inspection booking | IMPLEMENTED — UNVERIFIED |
| Building Services | Materials catalogue | /building-services/materials | — | — | Product purchase (cart) | IMPLEMENTED — UNVERIFIED |
| Building Services | Equipment rental | /building-services/equipment | — | — | Rental booking | IMPLEMENTED — UNVERIFIED |
| Building Services | Architectural design | — | — | — | Quote/project | NOT STARTED |
| Building Services | Building contractors | — | — | — | Quote/project/booking | NOT STARTED |
| Building Services | Emergency repair | — | — | — | Emergency/dispatch | NOT STARTED |
| Building Services | Admin: workers/bookings | — | — | admin/building-services/{workers,bookings} | — | IMPLEMENTED — UNVERIFIED |
| Transportation | Local rides | /transportation/ride-booking | — | admin/transportation/drivers, /rides | Direct booking | NOT STARTED |
| Transportation | Airport transfers / intercity / bus | /transportation | — | — | Direct booking | NOT STARTED |
| Transportation | Vehicle hire / moving / courier / freight / towing | /transportation/custom-request | — | — | Rental/quote/shipment | NOT STARTED |
| Flights | Search / booking / packages / Hajj-Umrah | /flights (legacy) | — | — | Assisted booking | VERIFIED |
| Flights | Modern Flight Services domain | /flights, /flights/results, /flights/status, /flights/calendar, /flights/manage, /flights/check-in, /flights/alerts, /flights/my-trips, /flights/loyalty, /flights/boarding-pass/{pnr}, /flights/{id} | — | admin/transport/flight-services | Flight retailing/booking (PNR, seats, ancillaries, fare families, loyalty) | VERIFIED |
| Vehicles Sales & Services | Marketplace / repairs / parts / roadside | — | — | — | Direct/assisted sale, booking | NOT STARTED |
| Needs | Category-admin contact | /needs/{slug}, /needs/{id} | — | — | Request Your Need (admin routing) | VERIFIED |
| Needs | Category photo policy | /needs/request | — | — | Request Your Need (per-category image rule) | VERIFIED |

Note: "IMPLEMENTED — UNVERIFIED" = code compiles/lints, backend e2e tests not yet run against configured DB.
