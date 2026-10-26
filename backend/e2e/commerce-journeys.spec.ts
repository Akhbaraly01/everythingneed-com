import { test, expect } from '@playwright/test';
import { webLogin, apiLogin } from './helpers/auth';

/**
 * Commerce journeys with no browser coverage before plan 012: the marketplace
 * cart and checkout, flight booking and the food ordering flow. Every probe
 * drives the real UI and then confirms the server-side result through the API.
 */

const CUSTOMER = { email: 'user@everythingneed.com', password: 'Password1' };

function bearer(token: string) {
    return { Authorization: `Bearer ${token}` };
}

/** The next calendar date (at least `fromDays` ahead) on one of these weekdays. */
function nextOperatingDate(weekdays: number[], fromDays = 2): string {
    const d = new Date();
    d.setUTCHours(0, 0, 0, 0);
    d.setUTCDate(d.getUTCDate() + fromDays);
    for (let i = 0; i < 14; i++) {
        if (weekdays.includes(d.getUTCDay())) return d.toISOString().slice(0, 10);
        d.setUTCDate(d.getUTCDate() + 1);
    }
    throw new Error('no operating date in the next two weeks');
}

/** The next calendar date on a weekday the flight does NOT operate. */
function nextClosedDate(weekdays: number[]): string {
    const d = new Date();
    d.setUTCHours(0, 0, 0, 0);
    d.setUTCDate(d.getUTCDate() + 2);
    for (let i = 0; i < 14; i++) {
        if (!weekdays.includes(d.getUTCDay())) return d.toISOString().slice(0, 10);
        d.setUTCDate(d.getUTCDate() + 1);
    }
    throw new Error('no closed date in the next two weeks');
}

test('shopper adds a product, checks out and tracks the paid order', async ({ page, request }) => {
    const token = await apiLogin(request, CUSTOMER);
    // A deterministic cart: whatever a previous run left behind is dropped.
    await request.delete('/api/cart', { headers: bearer(token) });

    const catalog = await (await request.get('/api/products?per_page=20')).json();
    const products = (catalog.data as Array<{ id: string; slug?: string; name: string; stock_quantity: number }>) ?? [];
    const product = products.find((p) => p.stock_quantity > 0);
    expect(product, 'a product in stock exists').toBeTruthy();

    await webLogin(page, CUSTOMER);
    await page.goto(`/products/${product.slug ?? product.id}`, { waitUntil: 'domcontentloaded' });

    await page.getByRole('button', { name: 'Add to cart' }).first().click();
    await expect(page.getByRole('button', { name: 'Added!' }).first()).toBeVisible({ timeout: 30_000 });

    // The drawer reads the cart from the API envelope - it used to crash.
    await page.goto('/', { waitUntil: 'domcontentloaded' });
    await page.getByRole('button', { name: 'Open cart' }).last().click();
    const drawer = page.getByRole('dialog', { name: 'Shopping cart' });
    await expect(drawer).toBeVisible({ timeout: 30_000 });
    await expect(drawer.getByText(product.name).first()).toBeVisible();
    await expect(drawer.getByText('Tax', { exact: false }).first()).toBeVisible();

    await drawer.getByRole('link', { name: 'View cart' }).click();
    await page.waitForURL('**/cart');
    await expect(page.getByText(product.name).first()).toBeVisible();
    await expect(page.getByText('Tax', { exact: false }).first()).toBeVisible();

    await page.getByRole('link', { name: 'Proceed to Checkout' }).click();
    await page.waitForURL('**/orders/checkout');

    await page.locator('#checkout-address').fill('12 Ring Road, Accra');
    await page.locator('#checkout-city').fill('Accra');
    await page.locator('#checkout-country').fill('Ghana');
    await page.locator('#checkout-phone').fill('0244000000');
    await page.getByRole('button', { name: 'Continue to Payment' }).click();

    // The summary shows the tax line the server already charges.
    await expect(page.getByText('Tax', { exact: false }).first()).toBeVisible();
    await page.getByRole('button', { name: /^Pay / }).click();

    await expect(page.getByRole('heading', { name: 'Order Placed & Paid' })).toBeVisible({ timeout: 45_000 });
    await expect(page.getByText(/^Order #/)).toBeVisible();

    // Server truth: the order is paid and the cart is empty again.
    const orders = await (await request.get('/api/product-orders', { headers: bearer(token) })).json();
    const rows = (orders.data as Array<{ id: string; status: string; order_number: string }>) ?? [];
    expect(rows.length).toBeGreaterThan(0);
    expect(rows[0]?.status).toBe('paid');

    const cart = await (await request.get('/api/cart', { headers: bearer(token) })).json();
    expect((cart.data as { item_count: number }).item_count).toBe(0);

    await page.getByRole('link', { name: 'Track Order' }).click();
    await expect(page.getByText(product.name).first()).toBeVisible({ timeout: 30_000 });
});

test('traveller books a flight on an operating day and sees the ticket', async ({ page, request }) => {
    const flights = await (await request.get('/api/flights')).json();
    const flight = (flights.data as Array<{
        id: string; flight_number: string; origin_city: string; destination_city: string;
        origin_code: string; destination_code: string; days_of_week: number[]; seats_available: number;
    }>).find((f) => f.days_of_week.length > 0 && f.days_of_week.length < 7 && f.seats_available > 2);
    expect(flight, 'a flight with operating days exists').toBeTruthy();

    await webLogin(page, CUSTOMER);
    await page.goto('/flights', { waitUntil: 'domcontentloaded' });

    await page.locator('#flight-origin').fill(flight!.origin_city);
    await page.locator('#flight-destination').fill(flight!.destination_city);
    await page.getByRole('button', { name: 'Search flights' }).click();

    await page.getByRole('link').filter({ hasText: flight!.flight_number }).first().click();
    await page.waitForURL(`**/flights/${flight!.id}`);

    // A day the flight does not operate is refused in the UI, not only later.
    const closedDate = nextClosedDate(flight!.days_of_week);
    await page.locator('#flight-travel-date').fill(closedDate);
    await expect(page.getByText('This flight does not operate on the selected date.')).toBeVisible();
    await expect(page.getByRole('button', { name: 'Confirm booking' })).toBeDisabled();

    const travelDate = nextOperatingDate(flight!.days_of_week);
    await page.locator('#flight-travel-date').fill(travelDate);
    await expect(page.getByText('This flight does not operate on the selected date.')).toBeHidden();
    await page.locator('#flight-passenger-name-0').fill('E2E Traveller');
    await page.locator('#flight-passenger-passport-0').fill('GHA1234567');
    await page.getByRole('button', { name: 'Confirm booking' }).click();

    await page.waitForURL('**/flights/confirmation/**', { timeout: 45_000 });
    await expect(page.getByText('Total fare')).toBeVisible();
    // No payment is taken online, so the page must not claim one was.
    await expect(page.getByText('No payment has been collected online for this booking.')).toBeVisible();
    await expect(page.getByText('E2E Traveller')).toBeVisible();

    await page.goto('/bookings', { waitUntil: 'domcontentloaded' });
    await expect(page.getByText(`Travel ${travelDate}`).first()).toBeVisible({ timeout: 30_000 });

    // Leave the dev database without an orphaned booking.
    const token = await apiLogin(request, CUSTOMER);
    const bookings = await (await request.get('/api/bookings', { headers: bearer(token) })).json();
    const rows = (bookings.data as Array<{ id: string; service_type: string; details?: { travel_date?: string } }>) ?? [];
    const mine = rows.find((b) => b.service_type === 'flight' && b.details?.travel_date === travelDate);
    expect(mine, 'the flight booking is listed').toBeTruthy();
    const cancelled = await request.post(`/api/bookings/${mine!.id}/cancel`, { headers: bearer(token) });
    expect(cancelled.status(), 'flight booking cancelled').toBe(200);
});

test('customer orders food, tracks it and cancels it from the history', async ({ page, request }) => {
    await webLogin(page, CUSTOMER);
    await page.goto('/food', { waitUntil: 'domcontentloaded' });
    // The food cart lives in localStorage: start from a known state.
    await page.evaluate(() => window.localStorage.removeItem('food_cart'));
    await page.reload({ waitUntil: 'domcontentloaded' });

    await expect(page.getByRole('heading', { name: 'Restaurants' }).first()).toBeVisible();
    await page.getByRole('link').filter({ hasText: 'Bella Italia' }).first().click();
    await page.waitForURL('**/food/**');

    // The menu used to blank out because the API returns prices as strings.
    await expect(page.getByRole('heading', { name: 'Bella Italia' })).toBeVisible();
    await expect(page.getByText('Signature Dish').first()).toBeVisible();

    await page.getByRole('button', { name: 'Add Signature Dish to cart' }).click();
    await expect(page.getByRole('link', { name: /View cart \(1\)/ })).toBeVisible({ timeout: 30_000 });

    await page.getByRole('link', { name: /View cart \(1\)/ }).click();
    await page.waitForURL('**/food/cart');
    await expect(page.getByText('Signature Dish').first()).toBeVisible();

    await page.locator('input[id^="food-item-note-"]').fill('Extra spicy please');
    await page.getByRole('button', { name: 'Increase quantity of Signature Dish' }).click();
    await expect(page.getByText('2', { exact: true }).first()).toBeVisible();
    await page.getByRole('link', { name: 'Proceed to Checkout' }).click();
    await page.waitForURL('**/food/checkout');

    await page.locator('#food-delivery-address').fill('12 Ring Road, Accra');
    await page.locator('#food-phone').fill('0244000000');
    await page.locator('#food-notes').fill('Leave at the gate');
    await page.getByRole('button', { name: 'Place Order' }).click();

    // The tracker used to blank out: it read fields the API never returns.
    await page.waitForURL('**/food/orders/**', { timeout: 45_000 });
    await expect(page.getByText('Order #FO-')).toBeVisible();
    await expect(page.getByRole('heading', { name: 'Bella Italia' })).toBeVisible();
    await expect(page.getByText('2x Signature Dish')).toBeVisible();
    await expect(page.getByText('Extra spicy please')).toBeVisible();
    await expect(page.getByText('12 Ring Road, Accra')).toBeVisible();

    await page.goto('/food/order-history', { waitUntil: 'domcontentloaded' });
    await expect(page.getByText('#FO-').first()).toBeVisible({ timeout: 30_000 });

    const token = await apiLogin(request, CUSTOMER);
    const orders = await (await request.get('/api/food/orders', { headers: bearer(token) })).json();
    const rows = (orders.data as Array<{ id: string; order_number: string; status: string; phone?: string; notes?: string }>) ?? [];
    const placed = rows.find((o) => o.phone === '0244000000');
    expect(placed, 'the food order is stored with its delivery phone').toBeTruthy();
    expect(placed!.notes).toBe('Leave at the gate');

    // Cancel from the history page.
    await page.getByRole('button', { name: 'Cancel' }).first().click();
    await expect(page.getByText('Cancelled', { exact: true }).first()).toBeVisible({ timeout: 30_000 });

    const after = await (await request.get('/api/food/orders', { headers: bearer(token) })).json();
    const afterRows = (after.data as Array<{ id: string; status: string }>) ?? [];
    expect(afterRows.find((o) => o.id === placed!.id)?.status).toBe('cancelled');
});
