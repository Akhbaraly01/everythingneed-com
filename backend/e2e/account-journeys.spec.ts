import { test, expect } from '@playwright/test';
import { webLogin, apiLogin } from './helpers/auth';

/**
 * Account journeys with no browser coverage before plan 013: the wallet
 * top-up, learning enrollment -> lesson -> certificate, and the needs
 * offer -> award decision. Every probe drives the real UI and then confirms
 * the server-side result through the API.
 */

const WALLET_USER = { email: 'user@everythingneed.com', password: 'Password1' };
const LEARNER = { email: 'customer@everythingneed.com', password: 'Password1' };
const VENDOR = { email: 'vendor@everythingneed.com', password: 'Password1' };
const SUPER = { email: 'super@everythingneed.com', password: 'password' };

function bearer(token: string) {
    return { Authorization: `Bearer ${token}` };
}

test('customer tops up the wallet and sees the new balance and ledger row', async ({ page, request }) => {
    const token = await apiLogin(request, WALLET_USER);

    const before = (await (await request.get('/api/wallet/available', { headers: bearer(token) })).json()).data;
    const start = Number(before.available);
    const amount = 12.34;

    await webLogin(page, WALLET_USER, '/wallet');
    await expect(page.getByRole('heading', { name: 'Wallet' }).first()).toBeVisible();

    await page.getByRole('button', { name: 'Deposit', exact: true }).first().click();

    const dialog = page.getByRole('dialog');
    await expect(dialog.getByRole('heading', { name: 'Deposit Funds' })).toBeVisible();
    await dialog.getByLabel('Amount').fill(String(amount));
    await dialog.getByRole('button', { name: 'Deposit', exact: true }).click();

    // The success toast carries the new balance (read from balance_after).
    await expect(page.getByText(/Deposited/).first()).toBeVisible({ timeout: 30_000 });

    // Server truth: the wallet is credited exactly once.
    const after = (await (await request.get('/api/wallet/available', { headers: bearer(token) })).json()).data;
    expect(Number(after.available) - start).toBeCloseTo(amount, 2);

    // The ledger row the customer just created is listed on the page.
    await expect(page.getByText(new RegExp(`Wallet top-up of ${amount}`)).first()).toBeVisible({
        timeout: 30_000,
    });
});

test('learner enrolls, starts the course, completes a lesson and claims the certificate', async ({ page, request }) => {
    const adminToken = await apiLogin(request, SUPER);
    const learnerToken = await apiLogin(request, LEARNER);
    const title = `E2E Learn ${Date.now()}`;

    // Setup: a published free course with one lesson (no enrollment fee).
    const created = await request.post('/api/admin/courses', {
        headers: bearer(adminToken),
        data: {
            title,
            description: 'A one-lesson course used by the enrollment e2e.',
            category: 'E2E',
            course_type: 'theory',
            instructor_name: 'E2E Instructor',
            price: 0,
        },
    });
    expect(created.status(), 'create course').toBe(201);
    const courseId = (await created.json()).data.id as string;

    const lessonCreated = await request.post(`/api/admin/courses/${courseId}/lessons`, {
        headers: bearer(adminToken),
        data: {
            title: 'E2E Introduction',
            content: 'Read this short lesson and mark it complete.',
            duration_minutes: 5,
        },
    });
    expect(lessonCreated.status(), 'create lesson').toBe(201);

    const published = await request.put(`/api/admin/courses/${courseId}/status`, {
        headers: bearer(adminToken),
        data: { status: 'published' },
    });
    expect(published.ok(), `publish -> ${published.status()}`).toBeTruthy();

    try {
        await webLogin(page, LEARNER, `/learn/${courseId}`);
        await expect(page.getByRole('heading', { name: title })).toBeVisible();
        // A free course must read "Free", never "$0".
        await expect(page.getByText('Free', { exact: true }).first()).toBeVisible();

        await page.getByRole('button', { name: 'Enroll Now' }).click();
        await expect(page.getByText(/Enrolled/).first()).toBeVisible({ timeout: 30_000 });

        // Server truth: the enrollment exists for this learner.
        const mine = (await (await request.get('/api/my-courses', { headers: bearer(learnerToken) })).json()).data ?? [];
        expect(
            mine.some((row: { course_id: string }) => row.course_id === courseId),
            'the enrollment is stored',
        ).toBe(true);

        // The page now offers a start link and the curriculum links to lessons.
        await expect(page.getByRole('heading', { name: 'Your progress' })).toBeVisible({ timeout: 30_000 });
        await page.getByRole('link', { name: /Start learning/ }).click();
        await page.waitForURL(new RegExp(`/learn/courses/${courseId}/lessons/`));
        await expect(page.getByRole('heading', { name: 'E2E Introduction' })).toBeVisible();

        await page.getByRole('button', { name: 'Mark Complete' }).click();
        await expect(page.getByText(/Lesson marked complete/).first()).toBeVisible({ timeout: 30_000 });
        // The progress bar takes the server's recomputed value immediately.
        await expect(page.getByText('100% complete')).toBeVisible();

        // Certificate: the course page unlocks the claim, the certificate
        // list names the real course (not the "Course" fallback).
        await page.goto(`/learn/${courseId}`, { waitUntil: 'domcontentloaded' });
        await page.getByRole('button', { name: 'Claim certificate' }).click();
        await expect(page.getByText(/Certificate issued/).first()).toBeVisible({ timeout: 30_000 });
        await page.waitForURL('**/learn/certificates');
        await expect(page.getByText(title).first()).toBeVisible();

        const certificates =
            (await (await request.get('/api/learn/my-certificates', { headers: bearer(learnerToken) })).json()).data ?? [];
        expect(
            certificates.some((cert: { course_title: string }) => cert.course_title === title),
            'the certificate records the course title',
        ).toBe(true);
    } finally {
        // Archive the artifact: it stays out of the public catalog, and the
        // course cannot be deleted while the learner enrollment exists.
        await request.put(`/api/admin/courses/${courseId}/status`, {
            headers: bearer(adminToken),
            data: { status: 'archived' },
        });
    }
});

test('requester accepts a provider offer from the offers page', async ({ page, request }) => {
    const customerToken = await apiLogin(request, LEARNER);
    const vendorToken = await apiLogin(request, VENDOR);
    const title = `E2E offer ${Date.now()}`;

    const created = await request.post('/api/need-requests', {
        headers: bearer(customerToken),
        data: {
            title,
            description: 'A need used by the offers e2e.',
            budget_min: 10,
            budget_max: 50,
            currency: 'USD',
        },
    });
    expect(created.status(), 'create need').toBe(201);
    const needId = (await created.json()).data.id as string;

    const offer = await request.post(`/api/need-requests/${needId}/offers`, {
        headers: bearer(vendorToken),
        data: { price: 35, message: 'E2E provider offer' },
    });
    expect(offer.status(), 'submit offer').toBe(201);
    const offerId = (await offer.json()).data.id as string;

    await webLogin(page, LEARNER, `/needs/my-needs/${needId}/offers`);
    await expect(page.getByRole('heading', { name: 'Offers' }).first()).toBeVisible();
    await expect(page.getByText(title).first()).toBeVisible();
    await expect(page.getByText('E2E provider offer')).toBeVisible();
    await expect(page.getByText('Awaiting decision').first()).toBeVisible();

    await page.getByTestId(`offer-accept-${offerId}`).click();

    // The page reloads the need and renders the accepted status.
    await expect(page.getByText('accepted', { exact: true }).first()).toBeVisible({ timeout: 30_000 });

    // Server truth: the need is accepted and the offer carries the decision.
    const detail = (await (
        await request.get(`/api/need-requests/${needId}`, { headers: bearer(customerToken) })
    ).json()).data;
    expect(detail.status).toBe('accepted');
    expect(
        (detail.offers ?? []).some(
            (row: { id: string; status: string }) => row.id === offerId && row.status === 'accepted',
        ),
        'the offer is accepted',
    ).toBe(true);
});
