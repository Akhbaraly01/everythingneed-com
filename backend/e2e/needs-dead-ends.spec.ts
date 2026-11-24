import { test, expect } from '@playwright/test';
import { apiLogin, webLogin } from './helpers/auth';

/**
 * NEEDS-006A — six customer dead ends on vertical hubs, verified end-to-end
 * against the seeded dev DB:
 *
 * D1 transport custom request (address-only quote) used to 422 forever.
 * D2 building-services provider booking dropped the chosen worker_id.
 * D3 building-services "My bookings" rows were not links (no detail page).
 * D5 /agriculture/workers queried a pool that never has agriculture rows.
 */

const CUSTOMER = { email: 'user@everythingneed.com', passwords: ['Password1', 'password'] };

test('transport quote request: address-only form submits and tracks', async ({
    page,
    request,
}) => {
    const token = await apiLogin(request, CUSTOMER);

    await webLogin(page, CUSTOMER);
    await page.goto('/transportation/custom-request', { waitUntil: 'domcontentloaded' });

    await page.getByTestId('cr-lane').selectOption('moving-services');
    await page.getByTestId('cr-pickup').fill('12 Independence Ave, Accra');
    await page.getByTestId('cr-dropoff').fill('Tema Harbour Gate 3');
    await page.getByTestId('cr-vehicle').selectOption('Truck');
    await page.getByTestId('cr-weight').fill('450');
    await page.getByTestId('cr-notes').fill('Playwright quote chain: two pallets of tiles.');
    const tomorrow = new Date(Date.now() + 86400000).toISOString().slice(0, 10);
    await page.getByTestId('cr-date').fill(tomorrow);
    await page.getByTestId('cr-submit').click();

    // Lands on the tracking page showing the booked state instead of the
    // toast error that used to fire on the permanent 422.
    await page.waitForURL(/\/transportation\/tracking\/[0-9a-f-]+/, { timeout: 30000 });
    await expect(page.getByTestId('booking-status')).toHaveText('requested');
    await expect(page.getByText('Playwright quote chain: two pallets of tiles.')).toBeVisible();

    // The row exists with the request details and no coordinates.
    const rideId = page.url().split('/').pop()!;
    const ride = await (
        await request.get(`/api/transport/bookings/${rideId}`, {
            headers: { Authorization: `Bearer ${token}` },
        })
    ).json();
    expect(ride.data.status).toBe('requested');
    expect(ride.data.service_type).toBe('moving-services');
    expect(ride.data.pickup_lat).toBeNull();
    expect(ride.data.vehicle_type).toBe('Truck');
    expect(ride.data.cargo_weight_kg).toBe(450);
});

test('building provider chain: request chosen provider -> linked row -> detail page', async ({
    page,
}) => {
    await webLogin(page, CUSTOMER);
    await page.goto('/building-services', { waitUntil: 'domcontentloaded' });

    // D2: request the first listed provider through the modal.
    const requestButtons = page.getByRole('button', { name: 'Request this provider' });
    await expect(requestButtons.first()).toBeVisible({ timeout: 30000 });
    await requestButtons.first().click();

    // Unique future date per run: the dev DB persists across projects/runs,
    // and same-worker same-slot bookings are (correctly) rejected as clashes.
    const daysOut = 30 + (Math.floor(Date.now() / 1000) % 300);
    const future = new Date(Date.now() + daysOut * 86400000).toISOString().slice(0, 10);
    await page.getByTestId('bs-date').fill(future);
    await page.getByTestId('bs-address').fill('5 Playwright Lane, Accra');
    await page.getByTestId('bs-description').fill('E2E chosen-provider booking.');
    await page.getByTestId('bs-submit').click();

    // Modal closes only on success; wait for it before touching the page.
    await expect(page.getByTestId('bs-submit')).toBeHidden({ timeout: 30000 });

    // D3: the new "My bookings" row is a link to its detail page.
    const row = page.locator(`[data-testid^="building-booking-"]`).first();
    await expect(row).toBeVisible({ timeout: 30000 });
    await row.click();
    await page.waitForURL(/\/building-services\/bookings\/[0-9a-f-]+/, { timeout: 30000 });
    await expect(page.getByText('5 Playwright Lane, Accra')).toBeVisible();
});

test('agriculture workers page lists farm workers from the job-seekers directory', async ({
    page,
}) => {
    // D5: seeded Farm Supervisor (category Agriculture) must render; before
    // the fix the page queried building-services and was permanently empty.
    await page.goto('/agriculture/workers', { waitUntil: 'domcontentloaded' });

    const card = page.getByText('Abena Danso').first();
    await expect(card).toBeVisible({ timeout: 30000 });

    // View & Hire routes to the canonical job-seeker profile page.
    const hire = page.getByRole('link', { name: 'View & Hire' }).first();
    await expect(hire).toHaveAttribute('href', /^\/job-seekers\/[0-9a-f-]+$/);
});
