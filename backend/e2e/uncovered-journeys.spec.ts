import { test, expect } from '@playwright/test';
import { webLogin, apiLogin } from './helpers/auth';

/**
 * Journeys that had no browser coverage at all: job applications, hotel
 * reservations, identity verification and ride booking. Each probe drives
 * the real UI and then confirms the server-side result through the API.
 */

const CUSTOMER = { email: 'user@everythingneed.com', password: 'Password1' };
const SUPER = { email: 'super@everythingneed.com', password: 'password' };

function bearer(token: string) {
    return { Authorization: `Bearer ${token}` };
}

/** Plain UTC calendar date, `days` from today. */
function dateOffset(days: number): string {
    const d = new Date();
    d.setUTCHours(0, 0, 0, 0);
    d.setUTCDate(d.getUTCDate() + days);
    return d.toISOString().slice(0, 10);
}

test('job seeker applies through the UI and finds the application listed', async ({ page, request }) => {
    // A fresh posting owned by someone else: the customer then sees the
    // Apply button and never hits the duplicate/own-post guards.
    const adminToken = await apiLogin(request, SUPER);
    const title = `E2E Applied Job ${Date.now()}`;
    const created = await request.post('/api/jobs', {
        headers: bearer(adminToken),
        data: {
            title,
            description: 'Fixture for the apply journey.',
            company: 'E2E Co',
            location: 'Accra',
            job_type: 'full_time',
        },
    });
    expect(created.status(), 'job created').toBe(201);
    const job = (await created.json()).data as { id: string };

    await webLogin(page, CUSTOMER);
    await page.goto(`/jobs/${job.id}/apply`, { waitUntil: 'domcontentloaded' });
    await expect(page.getByRole('heading', { name: `Apply for ${title}` })).toBeVisible();

    await page.locator('#job-cover-letter').fill('E2E cover letter for the apply journey.');
    await page.getByRole('button', { name: 'Submit Application' }).click();

    await expect(page.getByText('Application submitted!')).toBeVisible({ timeout: 30_000 });
    await page.waitForURL('**/jobs/applications');
    await expect(page.getByText(title).first()).toBeVisible();

    // Server truth: the application is on the applicant's own list.
    const customerToken = await apiLogin(request, CUSTOMER);
    const mine = await (
        await request.get('/api/jobs/my-applications', { headers: bearer(customerToken) })
    ).json();
    const rows = mine.data as Array<{ job_post?: { id?: string; title?: string } }>;
    expect(rows.some((row) => row.job_post?.id === job.id && row.job_post?.title === title)).toBeTruthy();
});

test('job seeker applies in one click from the job detail page', async ({ page, request }) => {
    // The detail-page Apply button posts straight to the JSON API. Before
    // plan 013 that Inertia request surfaced the raw error modal instead of
    // the confirmation toast.
    const adminToken = await apiLogin(request, SUPER);
    const title = `E2E Quick Apply ${Date.now()}`;
    const created = await request.post('/api/jobs', {
        headers: bearer(adminToken),
        data: {
            title,
            description: 'Fixture for the one-click apply journey.',
            company: 'E2E Co',
            location: 'Accra',
            job_type: 'full_time',
        },
    });
    expect(created.status(), 'job created').toBe(201);
    const job = (await created.json()).data as { id: string };

    await webLogin(page, CUSTOMER);
    await page.goto(`/jobs/${job.id}`, { waitUntil: 'domcontentloaded' });
    await expect(page.getByRole('heading', { name: title })).toBeVisible();

    await page.getByRole('button', { name: 'Apply Now' }).click();
    await expect(page.getByText('Application submitted!')).toBeVisible({ timeout: 30_000 });
    await expect(page.getByText('An unexpected error occurred.')).toHaveCount(0);

    // Server truth: the application is stored for this job.
    const customerToken = await apiLogin(request, CUSTOMER);
    const mine = await (
        await request.get('/api/jobs/my-applications', { headers: bearer(customerToken) })
    ).json();
    const rows = mine.data as Array<{ job_post?: { id?: string } }>;
    expect(rows.some((row) => row.job_post?.id === job.id), 'the application is stored').toBeTruthy();
});

test('guest reserves a hotel room, keeps it pending and cancels it', async ({ page, request }) => {
    const hotels = await (await request.get('/api/hotels')).json();
    const hotel = (hotels.data as Array<{ id: string; name: string }>)[0];
    expect(hotel, 'seeded hotels exist').toBeTruthy();

    // Unique dates per run: a half-finished run must not block the next one.
    const offset = 400 + (Date.now() % 120);
    const checkIn = dateOffset(offset);
    const checkOut = dateOffset(offset + 2);

    await webLogin(page, CUSTOMER);
    await page.goto(`/hotels/${hotel.id}/book`, { waitUntil: 'domcontentloaded' });

    await page.locator('input[name="room"]').first().check();
    await page.getByTestId('hotel-check-in').fill(checkIn);
    await page.getByTestId('hotel-check-out').fill(checkOut);
    await page.getByTestId('hotel-guests').fill('1');
    await page.getByTestId('hotel-reserve').click();

    await expect(page.getByRole('button', { name: 'Pay later - keep it pending' })).toBeVisible({
        timeout: 30_000,
    });
    await page.getByRole('button', { name: 'Pay later - keep it pending' }).click();
    await page.waitForURL('**/hotels/reservations');

    const card = page.locator('[data-testid^="hotel-reservation-"]').filter({ hasText: checkIn });
    await expect(card).toBeVisible();
    await expect(card.getByText('pending', { exact: true })).toBeVisible();
    await expect(card.getByText(/HTR-/)).toBeVisible();

    // Cancel from the reservation card, confirm inside the dialog.
    await card.getByRole('button', { name: 'Cancel reservation' }).click();
    const dialog = page.getByRole('dialog');
    await expect(dialog).toBeVisible();
    await dialog.getByRole('button', { name: 'Cancel reservation', exact: true }).click();

    await expect(page.getByText('Reservation cancelled.')).toBeVisible({ timeout: 30_000 });
    await expect(card.getByText('cancelled', { exact: true })).toBeVisible();
});

test('identity verification only ever exposes the masked document number', async ({ page, request }) => {
    // A dedicated account per run: the submission path can only be walked
    // once per user (a second submit is refused as already under review).
    const adminToken = await apiLogin(request, SUPER);
    const stamp = Date.now();
    const email = `e2e-kyc-${stamp}@everythingneed.com`;
    const created = await request.post('/api/admin/users', {
        headers: bearer(adminToken),
        data: {
            name: 'E2E KYC Applicant',
            email,
            password: 'Password1',
            role: 'user',
        },
    });
    expect(created.status(), 'dedicated account created').toBe(201);

    const account = { email, password: 'Password1' };
    await webLogin(page, account);
    await page.goto('/kyc', { waitUntil: 'domcontentloaded' });
    await expect(page.getByRole('heading', { name: 'Identity Verification (KYC)' })).toBeVisible();

    const documentNumber = `E2E-${stamp}-4821`;
    await page.locator('#kyc-full-name').fill('E2E KYC Applicant');
    await page.locator('#kyc-date-of-birth').fill('1990-05-17');
    await page.locator('#kyc-nationality').fill('GHA');
    await page.locator('#kyc-id-expiry').fill('2030-01-31');
    await page.locator('#kyc-address').fill('1 Independence Avenue, Accra');
    await page.locator('#kyc-document-type').selectOption('passport');
    await page.locator('#kyc-document-number').fill(documentNumber);
    await page.getByRole('button', { name: 'Submit for verification' }).click();

    await expect(page.getByText('Verification submitted.')).toBeVisible({ timeout: 30_000 });
    await expect(page.getByText(`****${documentNumber.slice(-4)}`)).toBeVisible();
    expect(await page.content(), 'raw document number is never rendered').not.toContain(documentNumber);

    // The API masks it too - the raw number never leaves the server.
    const token = await apiLogin(request, account);
    const kyc = await (await request.get('/api/kyc', { headers: bearer(token) })).json();
    expect(kyc.data.document_number_masked).toBe(`****${documentNumber.slice(-4)}`);
    expect(kyc.data.document_number).toBeUndefined();
    expect(kyc.data.document_front_path).toBeUndefined();
    expect(kyc.data.reviewed_by).toBeUndefined();
    expect(JSON.stringify(kyc), 'raw document number is never returned').not.toContain(documentNumber);
});

test('rider gets a fare band and the chosen vehicle follows the request', async ({ page, request }) => {
    await webLogin(page, CUSTOMER);
    await page.goto('/transportation/ride-booking', { waitUntil: 'domcontentloaded' });

    await page.locator('#ride-pickup-address').fill('Osu, Accra');
    await page.locator('#ride-dropoff-address').fill('Kotoka Airport, Accra');
    await page.locator('#pickup-lat').fill('5.5600');
    await page.locator('#pickup-lng').fill('-0.2200');
    await page.locator('#dropoff-lat').fill('5.6052');
    await page.locator('#dropoff-lng').fill('-0.1668');

    await page.getByRole('button', { name: 'Get fare estimate' }).click();
    await expect(page.getByText(/Estimated fare: \$\d+\.\d{2}\s*[\u2013-]\s*\$\d+\.\d{2} USD/)).toBeVisible({
        timeout: 30_000,
    });

    await page.getByRole('button', { name: 'Search Available Vehicles' }).click();
    const vehicle = page.getByRole('button', { name: /Toyota Corolla/ });
    await expect(vehicle).toBeVisible({ timeout: 30_000 });
    await vehicle.click();
    await page.getByRole('button', { name: 'Confirm Booking' }).click();

    await page.waitForURL('**/transportation/tracking/**');
    // The vehicle the rider picked is bound to the request, not dropped.
    await expect(page.getByText('Vehicle: Toyota Corolla')).toBeVisible();
    await expect(page.getByText('Kwame Mensah')).toBeVisible();
    await expect(page.getByText('Kotoka Airport, Accra')).toBeVisible();

    // Leave the dev database without an orphaned open request.
    const rideId = new URL(page.url()).pathname.split('/').pop() as string;
    const token = await apiLogin(request, CUSTOMER);
    const cancelled = await request.post(`/api/rides/${rideId}/cancel`, { headers: bearer(token) });
    expect(cancelled.status(), 'ride cancelled').toBe(200);
});

test('renter sends a viewing inquiry and the request is recorded', async ({ page, request }) => {
    const properties = await (await request.get('/api/properties')).json();
    const property = (properties.data as Array<{ id: string; title: string }>)[0];
    expect(property, 'seeded properties exist').toBeTruthy();

    const token = await apiLogin(request, CUSTOMER);
    const before = await (await request.get('/api/my-viewing-requests', { headers: bearer(token) })).json();
    const beforeCount = ((before.data as unknown[]) ?? []).length;

    await webLogin(page, CUSTOMER);
    await page.goto(`/properties/${property.id}/inquiry`, { waitUntil: 'domcontentloaded' });

    // The viewing date must not accept a past day: the min attribute is a
    // plain date, not a datetime string the browser would reject.
    const min = await page.locator('#property-viewing-date').getAttribute('min');
    expect(min, 'viewing date minimum is a plain date').toMatch(/^\d{4}-\d{2}-\d{2}$/);

    await page.locator('#property-inquiry-name').fill('E2E Renter');
    await page.locator('#property-inquiry-phone').fill('0244000000');
    await page.locator('#property-inquiry-email').fill('user@everythingneed.com');
    await page.locator('#property-viewing-date').fill(dateOffset(7));
    await page.locator('#property-viewing-time').fill('10:30');
    await page.locator('#property-inquiry-message').fill('E2E viewing inquiry');
    await page.getByRole('button', { name: 'Send Inquiry' }).click();

    await page.waitForURL(`**/properties/${property.id}`);
    await expect(page.getByRole('heading', { name: property.title }).first()).toBeVisible();

    const after = await (await request.get('/api/my-viewing-requests', { headers: bearer(token) })).json();
    const rows = (after.data as Array<{ message?: string; viewing_date?: string }>) ?? [];
    expect(rows.length).toBe(beforeCount + 1);
    expect(rows[0]?.message).toBe('E2E viewing inquiry');
    // viewing_date comes back as a timestamp - compare the calendar day.
    expect(String(rows[0]?.viewing_date).slice(0, 10)).toBe(dateOffset(7));
});
