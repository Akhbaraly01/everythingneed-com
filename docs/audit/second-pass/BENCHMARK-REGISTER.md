# Benchmark Register — Second Pass

| Reference class | Workflow studied | Existing implementation | Gap / action | Status |
|---|---|---|---|---|
| Thumbtack/TaskRabbit/Angi | private request → admin review → offers | NEEDS review queue, offers, escrow | approval redaction UI | partial |
| Zocdoc/Doctolib/Practo | center/doctor discovery and slots | 5-mode consultations, availability engine | emergency warning, disbursement | partial |
| Amazon/Jumia/Konga | product feed, cart, checkout | Inertia home feed, commerce | feed timeout mitigated; no production profiling | partial |
| Coursera/Udemy | course discovery/enrollment/certificates | Learn LMS | quiz enrollment gate | partial |
| PayPal/Wise/Stripe | ledger, idempotency, payouts | Wallet + payment adapters | aid disbursement absent | partial |
| Booking/Airbnb/Uber | booking lifecycle | Hotels/Rides modules | existing suites green | partial |

No proprietary code or assets copied.
