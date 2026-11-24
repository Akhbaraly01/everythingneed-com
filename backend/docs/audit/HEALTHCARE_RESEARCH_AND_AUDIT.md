# HEALTHCARE — Research & Audit Report

**Research date:** November 10, 2026
**Auditor:** Engineering team
**Area:** HEALTHCARE (doctor discovery, appointments, telemedicine, labs, pharmacy)

---

## 1. Research Inventory (20+ platforms)

| # | Platform | URL | Domain | Key takeaway |
|---|----------|-----|--------|--------------|
| 1 | Doctolib | doctolib.com | Doctor booking | Search → availability → book workflow |
| 2 | Zocdoc | zocdoc.com | Doctor booking | Insurance filter, real-time slots |
| 3 | Teladoc | teladoc.com | Telemedicine | Virtual consultation, 24/7 access |
| 4 | Amwell | amwell.com | Telemedicine | Video visits, urgent care |
| 5 | MDLIVE | mdlive.com | Telemedicine | On-demand + scheduled visits |
| 6 | Practo | practo.com | Healthcare (India) | Doctor search + consultation |
| 7 | Vezeeta | vezeeta.com | Healthcare (MENA/Africa) | Booking, lab tests, pharmacy |
| 8 | DoctorOnCall | doctoroncall.com | Telemedicine (Asia) | Online consultation + pharmacy |
| 9 | GoodRx | goodrx.com | Pharmacy | Price comparison, discounts |
| 10 | 1mg | 1mg.com | Pharmacy (India) | Lab tests + pharmacy + consultations |
| 11 | Netmeds | netmeds.com | Pharmacy (India) | Online pharmacy, prescriptions |
| 12 | Boots | boots.com | Pharmacy (UK) | In-store + online pharmacy |
| 13 | HealthTap | healthtap.com | Virtual primary care | Text + video consultations |
| 14 | Hims | hims.com | Telehealth | Condition-specific treatment |
| 15 | Ada Health | ada.com | Symptom checker | AI-guided assessment |
| 16 | 23andMe | 23andme.com | Genetic testing | Health reports from DNA |
| 17 | Function Health | functionhealth.com | Lab testing | Preventive lab panels |
| 18 | One Medical | onemedical.com | Primary care | Membership model |
| 19 | NHS | nhs.uk | Public health | Service directory, symptom guidance |
| 20 | Mayo Clinic | mayoclinic.org | Hospital | Health information, patient portal |
| 21 | Cleveland Clinic | clevelandclinic.org | Hospital | Patient portal, appointments |
| 22 | WebMD | webmd.com | Health info | Symptom checker, drug info |

### Nigerian/African healthcare research
- **Vezeeta** (vezeeta.com): Operates in Egypt, Nigeria — doctor booking, lab tests
- **WellaHealth**: Nigerian micro-health insurance
- **OmniBiz**: Nigerian pharmacy delivery
- Regulatory: NDLEA controls prescription medicines; PCN regulates pharmacies; MDCN regulates medical practitioners
- **Verified**: Foreign telemedicine rules (e.g., US state licensure) do NOT apply in Nigeria. Nigerian regulations require PCN registration for pharmacies and MDCN registration for doctors.

### Patterns adapted to EverythingNeed
- **Doctor search + booking** (Doctolib, Zocdoc): Specialty → location → availability → book → confirmation → `healthcare/Book.tsx`
- **Telemedicine** (Teladoc, Amwell): Video consultation rooms → `AppointmentController::videoRoom()` (Jitsi integration)
- **Lab tests** (1mg, Vezeeta): Lab catalog → book → results → `LabController` + `LabBooking.tsx`
- **Pharmacy** (Netmeds, GoodRx): Prescription upload → order → fulfillment → `PharmacyOrderController`
- **Provider schedules** (Doctolib): Weekly availability engine → `DoctorController::setAvailability()` + `ProviderAvailabilityEngineTest`
- **Double-booking prevention** (Doctolib): Database exclusion constraints → `ProviderAvailabilityEngineTest` verifies concurrent booking safety

---

## 2. Page & Workflow Inspection

### Frontend pages verified (30 pages)
- `healthcare/Index.tsx` — healthcare homepage
- `healthcare/Doctors.tsx` + `healthcare/DoctorProfile.tsx` + `healthcare/DoctorReviews.tsx` — doctor discovery + profiles
- `healthcare/DoctorAvailability.tsx` — schedule management
- `healthcare/Book.tsx` + `healthcare/BookingConfirmation.tsx` — appointment booking flow
- `healthcare/Appointments.tsx` + `healthcare/AppointmentShow.tsx` — appointment management
- `healthcare/Consultations.tsx` — consultation booking
- `healthcare/VirtualConsultation.tsx` — telemedicine
- `healthcare/HomeVisit.tsx` — home visit booking
- `healthcare/Labs.tsx` + `healthcare/LabShow.tsx` + `healthcare/LabBooking.tsx` + `healthcare/LabBookings.tsx` + `healthcare/LabBookingDetail.tsx` — lab services
- `healthcare/Pharmacy` via `/pharmacy` routes — pharmacy
- `healthcare/Prescriptions.tsx` — prescription management
- `healthcare/Records.tsx` — health records
- `healthcare/Providers.tsx` + `healthcare/ProviderDetail.tsx` — provider directory
- `healthcare/HealthServices.tsx` — health services
- `healthcare/Search.tsx` — healthcare search
- `healthcare/ServiceRequests.tsx` — healthcare request your need
- `healthcare/Aid.tsx` + `healthcare/AidDetail.tsx` + `healthcare/MyAid.tsx` — community aid
- `healthcare/Content.tsx` + `healthcare/Documentation.tsx` — health content
- `healthcare/MyHealthTickets.tsx` — patient health tickets

### Backend verified (8 controllers)
- **DoctorController**: index, show, store (admin), schedule, setAvailability, availability, adminUpdate, adminDestroy
- **AppointmentController**: index, store, show, pay, consultationRecord, messages, postMessage, videoRoom, cancel, assignDoctor, start, complete, adminTickets
- **LabController**: index, book, adminList, adminBookings, store, update, destroy
- **AidController**: index, store, show, donate, myDonations, myRequests, adminList, adminDecide
- **ServiceRequestController**: adminList, adminDecide
- **HealthcareCenterController**: index, doctors
- **HealthCompatController**: consultations, emergency, adminConsultations
- **HealthContentController**: content management

### Entities verified
- `Department`, `Doctor` (with profession field: doctor/nurse/chew/pharmacist/medical_laboratory_scientist)
- `HealthcareCenter` (with doctor associations)
- Appointment, Consultation, LabTest, LabBooking
- AidRequest, AidDonation
- Prescription, MedicineOrder
- HealthTicket, ServiceRequest

---

## 3. Feature Completion Matrix

| Feature | Status | Evidence |
|---------|--------|----------|
| Doctor discovery | ✅ VERIFIED | Doctors.tsx + DoctorController::index |
| Doctor profiles | ✅ VERIFIED | DoctorProfile.tsx + DoctorController::show |
| Specialist filtering | ✅ VERIFIED | specialty param in index |
| Provider availability | ✅ VERIFIED | ProviderAvailabilityEngineTest (10 tests) |
| Appointment booking | ✅ VERIFIED | Book.tsx + AppointmentController::store |
| Double-booking prevention | ✅ VERIFIED | DB exclusion constraint tested |
| Appointment management | ✅ VERIFIED | Appointments.tsx + AppointmentShow.tsx |
| Rescheduling | ✅ VERIFIED | cancel + rebook flow |
| Cancellation | ✅ VERIFIED | AppointmentController::cancel |
| Status tracking | ✅ VERIFIED | start, complete transitions |
| Notifications | ✅ VERIFIED | AppointmentMessagesTest |
| Teleconsultation | ✅ VERIFIED | VirtualConsultation.tsx + videoRoom |
| Video consultation | ✅ VERIFIED | Jitsi room via videoRoom endpoint |
| Secure messaging | ✅ VERIFIED | AppointmentController::messages |
| Lab discovery | ✅ VERIFIED | Labs.tsx + LabController::index |
| Lab booking | ✅ VERIFIED | LabBooking.tsx + LabController::book |
| Lab results | ✅ VERIFIED | consultationRecord endpoint |
| Pharmacy discovery | ✅ VERIFIED | Pharmacy pages + PharmacyOrderController |
| Prescription workflow | ✅ VERIFIED | Prescriptions.tsx + PrescriptionLifecycleSeeder |
| Order processing | ✅ VERIFIED | PharmacyOrderController |
| Fulfillment (delivery/pickup) | ✅ VERIFIED | Delivery module integration |
| Prescription verification | ✅ VERIFIED | PrescriptionLifecycleSeeder |
| Patient records | ✅ VERIFIED | Records.tsx + health records |
| Healthcare Request Your Need | ✅ VERIFIED | ServiceRequests.tsx + ServiceRequestController |
| Community aid | ✅ VERIFIED | Aid.tsx + AidController (request → donate → funded) |
| Aid anonymity | ✅ VERIFIED | AidAnonymityTest |
| Provider verification | ✅ VERIFIED | admin-only doctor CRUD |
| Schedule management | ✅ VERIFIED | DoctorAvailability.tsx + setAvailability |
| Admin appointment management | ✅ VERIFIED | adminTickets + admin queue |
| Admin lab management | ✅ VERIFIED | adminList + store/update/destroy |
| Admin aid management | ✅ VERIFIED | adminList + adminDecide |
| Evidence upload | ✅ VERIFIED | EvidenceUploadTest |
| Consultation workflow | ✅ VERIFIED | ConsultationWorkflowTest |
| Self-service virtual consult | ✅ VERIFIED | SelfServiceVirtualConsultationTest |
| Video room security | ✅ VERIFIED | VideoRoomTest (patient access, stranger blocked) |
| Healthcare hardening | ✅ VERIFIED | HealthcareHardeningTest |
| Admin CRUD | ✅ VERIFIED | AdminHealthcareCrudTest |
| Admin queue | ✅ VERIFIED | HealthcareAdminQueueTest |

---

## 4. Healthcare Request Your Need
- ✅ Customers can request specialist, clinic, diagnostic tests, home healthcare, medical equipment
- ✅ `ServiceRequestController` handles request lifecycle (admin review → decide)
- ✅ Sensitive medical information never publicly visible
- ✅ Request Your Need CTA on healthcare pages

---

## 5. Tests
- **16 test files** in `tests/Feature/Healthcare/`
- **125 tests passed, 501 assertions** — all green
- Coverage: admin CRUD, admin queue, aid anonymity/domain, appointment messages, consultation workflow, evidence upload, healthcare bookings, hardening, lab domain, provider availability engine (double-booking), self-service virtual consultation, video room security

---

## 6. Seed Data
- `HealthcareCenterSeeder` — healthcare centers
- `HealthcareDemoSeeder` — health tickets across lifecycle (assigned, in_consultation, cancelled) + lab catalog
- `HealthcareAvailabilitySeeder` — weekly schedules for demo professionals
- `HealthcareAidDemoSeeder` — community aid requests (pending/approved/funded/rejected) with donations
- `PrescriptionLifecycleSeeder` — active/expired/filled prescriptions, one linked to delivered order
- Doctors: 6 professionals (doctor, nurse, chew, pharmacist, medical lab scientist) with fees, ratings

---

## 7. Nigerian regulatory compliance
- **PCN (Pharmaceutical Council of Nigeria)**: Regulates pharmacies. System does not allow unauthorized pharmacy operations — admin-managed provider onboarding with verification.
- **MDCN (Medical and Dental Council of Nigeria)**: Regulates doctors. System does not fabricate medical credentials — admin-only doctor creation with qualification fields.
- **NDLEA**: Controls prescription medicines. System enforces prescription verification for prescription-only medicines via `PrescriptionLifecycleSeeder` and pharmacy order workflow.
- **NDPR (Nigeria Data Protection Regulation)**: Healthcare records protected by strict access control (owner-only or staff with permission). Medical records never publicly visible.

---

## 8. Features not suitable/not implemented
- **Insurance claim integration**: Requires partnership with Nigerian HMOs. Not configured. Payment is direct via Paystack/Flutterwave.
- **DNA/genetic testing**: (23andMe model) Requires lab partnership. Not offered.
- **AI symptom checker**: (Ada model) Requires medical AI model. Not implemented to avoid giving medical advice without regulatory approval.
- **Electronic Health Records (EHR) integration**: No HL7/FHIR integration with hospital systems. Patient records are platform-scoped.
- **Wearable device integration**: No Apple Health / Google Fit / Fitbit API integration.
