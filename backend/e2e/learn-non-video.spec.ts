import { test, expect } from '@playwright/test';
import { apiLogin, webLogin } from './helpers/auth';

/**
 * LEARN-003A (non-video lessons) - end-to-end: a text lesson and a
 * resources-only lesson are created through the real admin APIs, a
 * title-only lesson is refused by backend validation, and the learner
 * renders both shapes without a video and without the old empty box.
 */

const CUSTOMER = { email: 'user@everythingneed.com', passwords: ['Password1', 'password'] };
const SUPER = { email: 'super@everythingneed.com', passwords: ['password', 'Password1'] };

function bearer(token: string) {
    return { Authorization: `Bearer ${token}` };
}

test('non-video lessons: text and resources render without a video', async ({ page, request }) => {
    const token = await apiLogin(request, SUPER);
    const stamp = Date.now();

    // A course carrying two non-video lessons, created through the admin API.
    const courseRes = await request.post('/api/admin/courses', {
        headers: bearer(token),
        data: {
            title: `E2E Non-Video Course ${stamp}`,
            description: 'Proves text and download lessons render without video.',
            category: 'e2e',
            course_type: 'theory',
            instructor_name: 'E2E Instructor',
            price: 0,
        },
    });
    expect(courseRes.status(), 'course created').toBe(201);
    const courseId = (await courseRes.json()).data.id as string;

    const textRes = await request.post(`/api/admin/courses/${courseId}/lessons`, {
        headers: bearer(token),
        data: {
            title: 'E2E text lesson',
            content:
                '<p>Read this field guide chapter.</p>' +
                '<img src="https://example.com/plot-layout.jpg" alt="Plot layout">' +
                '<audio controls src="https://example.com/field-notes.mp3"></audio>',
        },
    });
    expect(textRes.status(), 'text lesson created').toBe(201);
    const textId = (await textRes.json()).data.id as string;

    const materialsRes = await request.post(`/api/admin/courses/${courseId}/lessons`, {
        headers: bearer(token),
        data: {
            title: 'E2E materials lesson',
            resources: [{ title: 'Worksheet PDF', url: 'https://example.com/worksheet.pdf' }],
        },
    });
    expect(materialsRes.status(), 'materials lesson created').toBe(201);
    const materialsId = (await materialsRes.json()).data.id as string;

    // Backend validation refuses a title-only (empty) lesson.
    const empty = await request.post(`/api/admin/courses/${courseId}/lessons`, {
        headers: bearer(token),
        data: { title: 'E2E empty lesson' },
    });
    expect(empty.status(), 'title-only lesson refused').toBe(422);
    expect((await empty.json()).errors.content, 'the refusal names the missing body').toBeTruthy();

    const published = await request.put(`/api/admin/courses/${courseId}/status`, {
        headers: bearer(token),
        data: { status: 'published' },
    });
    expect(published.status(), 'course published').toBe(200);

    await webLogin(page, CUSTOMER, '/learn');

    // Text lesson: the prose renders in place of a player, no empty box,
    // and image/audio markup inside content survives the sanitizer.
    await page.goto(`/learn/courses/${courseId}/lessons/${textId}`, { waitUntil: 'domcontentloaded' });
    await expect(page.getByRole('heading', { name: 'E2E text lesson' }).first()).toBeVisible({ timeout: 15_000 });
    await expect(page.getByText('Read this field guide chapter.')).toBeVisible();
    await expect(page.getByTestId('lesson-empty-state')).toHaveCount(0);
    // No video embed mounts for a text lesson (layout widgets may use iframes elsewhere).
    await expect(page.locator('iframe[src*="youtube"], iframe[src*="vimeo"], iframe[src*="jit.si"]')).toHaveCount(0);
    await expect(page.locator('img[src="https://example.com/plot-layout.jpg"]')).toBeAttached();
    await expect(page.locator('audio[src="https://example.com/field-notes.mp3"]')).toBeAttached();

    // Materials lesson: hint + resources panel replace the player.
    await page.goto(`/learn/courses/${courseId}/lessons/${materialsId}`, { waitUntil: 'domcontentloaded' });
    await expect(page.getByTestId('lesson-materials-hint')).toBeVisible({ timeout: 15_000 });
    const resources = page.getByTestId('lesson-resources');
    await expect(resources).toBeVisible();
    await expect(resources.getByText('Worksheet PDF')).toBeVisible();
    await expect(resources.locator('a[href="https://example.com/worksheet.pdf"]')).toHaveCount(1);
    await expect(page.getByTestId('lesson-empty-state')).toHaveCount(0);

    await expect(page.getByText('An unexpected error occurred.')).toHaveCount(0);
});
