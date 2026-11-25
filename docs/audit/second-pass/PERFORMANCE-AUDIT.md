# Performance Audit — Second Pass

- Home feed: duplicate route removed; 30s timeout/retry prevents permanently disabled See More. Server response for page 2/per_page 48 measured ~9.9s on single-process PHP dev server; not a production benchmark.
- Product listing query budget: 7 constant queries (count, price range, condition facets, categories, subcategories, brand ids, brands); threshold raised from 6 to 8.
- GeoSeeder linkage optimized from Eloquent model hydration to raw chunked rows; full geo seed completed in 333s.
- No claim of production scalability; Windows `php -S` is single-process.

Status: PARTIAL.
