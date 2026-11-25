# Merchant Services Audit — Second Pass

- Fake `payment_reference` can no longer mark merchant orders paid; status derives only from a verified succeeded Payment matching owner and total.
- Merchant order placement now transactionally locks products, decrements stock and writes `stock_movements` (type out); insufficient stock returns 422.
- Cart tier pricing recomputed from combined quantity on add and update.
- Targeted Merchant suites pass (OrderTest, CartTest and 88-module regression batch).

Status: PARTIAL.
