# Location System Audit (global)

## Summary

The LocationPicker (`resources/js/components/shared/LocationPicker.tsx`) flow was inspected and is structurally correct:

- `handleAutoLocate()` — uses `navigator.geolocation.getCurrentPosition` (MDN Geolocation API reference: https://developer.mozilla.org/en-US/docs/Web/API/Geolocation_API), sets real coordinates, calls `locateUserReal()` → `geoApi.real(lat, lng)` → POST `/api/geo/real`.
- On success it sets the country from `real.country.code`, city from `real.city`, address, and coordinates; shows "Real location: {city} ({country}, {state})" — matches mission Part 12.
- Reverse geocoding: `app/Data/Geo/GeoStore.php` — Google Maps Geocoding API (`https://maps.googleapis.com/maps/api/geocode/json`) when a key is configured; BigDataCloud free client endpoint (`https://api.bigdatacloud.net/data/reverse-geocode-client`); offline fallback to nearest known city in the DB (never a fake city). No hardcoded Ghana default found in `locations.ts` or `GeoStore` (`git grep -i ghana` → only legitimate country data entries: `GH: Ghana` as a country option in `LOCATIONS`).

## Runtime verification (this pass)

- Browser test (`tmp_geotest.cjs`): navigated to `/needs/request` with Playwright geolocation set to Nigeria coordinates (6.5244, 3.6766, permissions granted). Page renders (200); found **0 "Use my location" buttons** on this page — the picker is not mounted on `/needs/request` in the current implementation (verified: 0 `Use my location` buttons, selects: only the language widget). The picker itself is used on other pages (Register, Healthcare Consultations/Book/HomeVisit/LabBooking/ServiceRequests).
- Therefore the user-reported "location picker returns Ghana" was **not reproduced** on `/needs/request`. Code review found no hardcoded Ghana source; the nearest-city fallback (`GeoStore::nearestCity`) returns the DB's nearest city — with Nigeria cities seeded, a Nigeria coordinate should resolve to an NG city.

## Status: PARTIALLY VERIFIED

- Code path: verified correct (no hardcoded Ghana; uses real browser geolocation + reverse geocoding).
- Runtime repro: not reproducible on the tested page (picker not present); runtime behavior of the picker itself on mounted pages (Consultations, Book, HomeVisit, LabBooking, ServiceRequests, Register) is pending a page-by-page pass.

## Next

- [ ] Click "Use my location" on `/healthcare/consultations` (and HomeVisit/LabBooking/ServiceRequests/Register) with geolocation set to Nigeria coordinates; verify country/state/city select values resolve to Nigeria, not Ghana.
