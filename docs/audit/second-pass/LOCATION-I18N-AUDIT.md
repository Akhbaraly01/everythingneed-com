# Location / i18n Audit — Second Pass

- `GeoController::citiesSearch`, `searchStates`, `searchCities` now read `q` from the query string instead of an absent route parameter; new `GeoSearchTest` passes.
- Geo seeder optimized and completed: 250 countries, 5268 states, global cities linked; `geo_cities.attribution` migration added to match countries/states provenance.
- Browser verified `/api/geo/states/GH` (16 states) and search endpoints for Ashanti/Kumasi.
- `AutoTranslateController` reviewed: disabled/unsupported/oversized/provider failure return 503/422 and never blank the page.
- Country/state/city selectors are searchable; browser-level full i18n switch remains for user review.

Status: PARTIAL (verification-only gaps for theme/locale switcher).
