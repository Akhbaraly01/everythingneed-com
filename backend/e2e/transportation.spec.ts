import { test, expect } from '@playwright/test';
import { apiLogin, webLogin } from './helpers/auth';

/**
 * The transportation vertical, end to end against the seeded dev DB.
 *
 * The journey is the one the product promises: a customer books a lane, a
 * verified provider quotes it, the customer accepts that quote, the provider
 * starts and completes the job, and every step shows up in the event trail.
 *
 * The provider is a seeded demo driver (approved by the seeder), so the
 * moderation rule - only a verified provider may quote - is exercised too.
 */

const CUSTOMER = { email: 'user@everythingneed.com', passwords: ['Password1', 'password'] };
const PROVIDER = { email: 'yaw.mover@everythingneed.com', passwords: ['password'] };

test('transport booking: customer books -> provider quotes -> customer accepts -> job completes', async ({
    page,
    request,
    context,
}) => {
    const customerToken = await apiLogin(request, CUSTOMER);
    const providerToken = await apiLogin(request, PROVIDER);

    // ── The customer books a moving job ──────────────────────────────────
    await webLogin(page, CUSTOMER);
    await page.goto('/transportation/custom-request', { waitUntil: 'domcontentloaded' });

    await page.getByTestId('cr-lane').selectOption('moving-services');
    await page.getByTestId('cr-pickup').fill('14 Mango Street, Accra');
    await page.getByTestId('cr-dropoff').fill('9 Bypass Road, Tema');
    await page.getByTestId('cr-weight').fill('320');
    await page.getByTestId('cr-quantity').fill('2');
    await page.getByTestId('cr-notes').fill('Two bedrooms and a kitchen table.');
    await page.getByTestId('cr-submit').click();

    await page.waitForURL(/\/transportation\/tracking\/[0-9a-f-]+/, { timeout: 30000 });
    const bookingId = page.url().split('/').pop()!;
    await expect(page.getByTestId('booking-status')).toHaveText('requested');

    // The price is the server's own number.
    const placed = await (
        await request.get(`/api/transport/bookings/${bookingId}`, {
            headers: { Authorization: `Bearer ${customerToken}` },
        })
    ).json();
    expect(placed.data.status).toBe('requested');
    expect(placed.data.fare).toBeGreaterThan(0);
    expect(placed.data.events.length).toBeGreaterThan(0);

    // ── The provider sees it in the open feed and quotes it ──────────────
    await webLogin(page, PROVIDER);
    await page.goto('/transportation/driver', { waitUntil: 'domcontentloaded' });

    const quoteButton = page.getByTestId(`quote-${bookingId}`);
    await expect(quoteButton).toBeVisible({ timeout: 30000 });
    await quoteButton.click();

    await page.getByTestId('quote-price').fill('145');
    await page.getByTestId('quote-note').fill('Van and two movers for three hours.');
    await page.getByTestId('quote-submit').click();

    // The provider who quoted can follow their own quote on the booking.
    const quoted = await (
        await request.get(`/api/transport/bookings/${bookingId}`, {
            headers: { Authorization: `Bearer ${providerToken}` },
        })
    ).json();
    expect(quoted.data.status).toBe('quoted');
    expect(quoted.data.quoted_price).toBe(145);

    // ── The customer accepts that quote ─────────────────────────────────
    await webLogin(page, CUSTOMER);
    await page.goto(`/transportation/tracking/${bookingId}`, { waitUntil: 'domcontentloaded' });

    await expect(page.getByTestId('booking-status')).toHaveText('quoted');
    await expect(page.getByText('Van and two movers for three hours.')).toBeVisible();

    await page.getByTestId('accept-quote').first().click();
    await expect(page.getByTestId('booking-status')).toHaveText('accepted', { timeout: 30000 });

    // ── The provider starts and completes the job ───────────────────────
    await webLogin(page, PROVIDER);
    await page.goto('/transportation/driver', { waitUntil: 'domcontentloaded' });

    await page.getByRole('button', { name: 'Start', exact: true }).first().click();
    await expect(page.getByText('in progress').first()).toBeVisible({ timeout: 30000 });

    await page.getByRole('button', { name: 'Complete', exact: true }).first().click();
    await expect(page.getByText('completed').first()).toBeVisible({ timeout: 30000 });

    // ── The event trail tells the whole story ───────────────────────────
    const finished = await (
        await request.get(`/api/transport/bookings/${bookingId}`, {
            headers: { Authorization: `Bearer ${customerToken}` },
        })
    ).json();

    expect(finished.data.status).toBe('completed');
    expect(finished.data.fare).toBe(145);
    expect(finished.data.events.map((e: { action: string }) => e.action)).toEqual([
        'requested',
        'quoted',
        'quote_accepted',
        'started',
        'completed',
    ]);

    await context.close();
});

test('transportation hub: the lanes and their live counts are on the page', async ({ page }) => {
    await page.goto('/transportation', { waitUntil: 'domcontentloaded' });

    await expect(page.getByTestId('vertical-grid-transportation')).toBeVisible({ timeout: 30000 });
    await expect(page.getByTestId('transport-lane-moving-services')).toBeVisible();
    await expect(page.getByTestId('transport-lane-freight-services')).toBeVisible();
    await expect(page.getByText('live bookings').first()).toBeVisible();
});
