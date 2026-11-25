# HEALTHCARE Audit — Second Pass

## Verified changes
- Five consultation modes present UI+backend: physical at center, virtual at center, virtual at home, physical at home, self-service.
- Center search: server-side `q`, `per_page` up to 100, portable LIKE, `doctor_count` aligned with in-person fee rule; browser verified center selection returns 2 doctors.
- Doctor management accepts `center_id` and `virtual_center_fee`; directory filters now match booking fee rules.
- `BookAppointment::randomDoctorForSlot()` honors `center_id`; request validation accepts center.
- Healthcare Aid donations locked/atomic; public payload whitelist; cross-user idempotency 422; donation throttled.
- Pharmacy prescriptions require verified, unexpired, item-covering prescription for Rx/Controlled; OTC preserved; new verification endpoint.
- Video room test corrected to paid precondition; config cache cleared so tests honor `BROADCAST_CONNECTION=log`.

## Remaining
- No aid disbursement/payout lifecycle.
- Emergency intake warning/acknowledgement not implemented; allergies/medicines remain structured only in intake JSON.
- `capacity > 1` cannot be consumed due unique slot constraint.
