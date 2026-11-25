# Commerce / Checkout Audit — Second Pass

- Product order lifecycle, payment amount verification, refunds/returns and vendor transitions covered by existing and updated suites.
- Vendor order 500 traced to cached `BROADCAST_CONNECTION=reverb`; cleared config cache so test env uses log broadcaster and workflow passes.
- Product listing query budget: 7 constant queries (facets + list), updated threshold 8.
- Inventory negative-stock guard added.

Status: PARTIAL.
