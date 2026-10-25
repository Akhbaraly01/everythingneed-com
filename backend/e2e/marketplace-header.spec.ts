import { test, expect } from '@playwright/test';
import { webLogin } from './helpers/auth';

const CUSTOMER = { email: 'customer@everythingneed.com', passwords: ['password', 'Password1'] };
const SUPER = { email: 'super@everythingneed.com', password: 'password' };
const VENDOR = { email: 'vendor@everythingneed.com', passwords: ['password', 'Password1'] };

/**
 * Marketplace header: the mobile slot carries a real menu button (not the
 * brand badge) and it opens a working navigation drawer; desktop keeps the
 * brand lockup and the inline nav.
 */

test('mobile header shows the menu button instead of the brand badge', async ({ page }) => {
    await page.setViewportSize({ width: 390, height: 844 });
    await page.goto('/', { waitUntil: 'domcontentloaded' });

    const menuButton = page.getByRole('button', { name: 'Open menu' });
    await expect(menuButton).toBeVisible();
    await expect(menuButton).toContainText('');

    const brandBadge = page.locator('header span.bg-primary').first();
    await expect(brandBadge).toBeHidden();
});

test('mobile menu opens, lists navigation and closes after navigating', async ({ page }) => {
    await page.setViewportSize({ width: 390, height: 844 });
    await page.goto('/', { waitUntil: 'domcontentloaded' });

    await page.getByRole('button', { name: 'Open menu' }).click();

    const drawer = page.getByTestId('site-nav-mobile-drawer');
    await expect(drawer).toBeVisible();
    await expect(drawer.locator('a').first()).toBeVisible();

    await drawer.locator('a').first().click();
    await expect(drawer).toBeHidden();
});

test('the drawer is anchored to the left edge and closes with Escape or backdrop', async ({ page }) => {
    await page.setViewportSize({ width: 390, height: 844 });
    await page.goto('/', { waitUntil: 'domcontentloaded' });

    const menuButton = page.getByRole('button', { name: 'Open menu' });
    await menuButton.click();

    const drawerPanel = page.locator('.drawer-in-left');
    await expect(drawerPanel).toBeVisible();
    const box = await drawerPanel.boundingBox();
    expect(box, 'drawer panel must be measured').not.toBeNull();
    expect(box!.x, 'drawer must slide in from the left edge').toBeLessThan(4);
    await expect(menuButton).toHaveAttribute('aria-expanded', 'true');

    // Escape closes the modal drawer.
    await page.keyboard.press('Escape');
    await expect(drawerPanel).toBeHidden();
    await expect(menuButton).toHaveAttribute('aria-expanded', 'false');

    // Backdrop click closes it too.
    await menuButton.click();
    await expect(drawerPanel).toBeVisible();
    await page.mouse.click(370, 400);
    await expect(drawerPanel).toBeHidden();
});

test('the drawer traps keyboard focus and returns it to the trigger', async ({ page }) => {
    await page.setViewportSize({ width: 390, height: 844 });
    await page.goto('/', { waitUntil: 'domcontentloaded' });

    const menuButton = page.getByRole('button', { name: 'Open menu' });
    await menuButton.click();

    const panel = page.locator('.drawer-in-left');
    const closeButton = page.getByRole('button', { name: 'Close menu' });
    await expect(panel).toBeVisible();
    await expect(closeButton).toBeFocused();

    // Shift+Tab from the first control wraps to the last control in the panel.
    await page.keyboard.press('Shift+Tab');
    await expect(panel.locator('a').last()).toBeFocused();

    // Tab from the last control wraps back to the close button.
    await page.keyboard.press('Tab');
    await expect(closeButton).toBeFocused();

    await page.keyboard.press('Escape');
    await expect(panel).toBeHidden();
    await expect(menuButton).toBeFocused();
});

test('desktop header keeps the brand lockup and hides the menu button', async ({ page }) => {
    await page.setViewportSize({ width: 1440, height: 900 });
    await page.goto('/', { waitUntil: 'domcontentloaded' });

    await expect(page.getByTestId('site-nav-header')).toBeVisible();
    await expect(page.getByRole('button', { name: 'Open menu' })).toBeHidden();
    await expect(page.locator('header span.bg-primary').first()).toBeVisible();
});

test('the menu button shows the signed-in customer sidebar in any view', async ({ page }) => {
    await page.setViewportSize({ width: 390, height: 844 });
    await webLogin(page, CUSTOMER, '/dashboard');

    for (const view of ['/dashboard', '/products', '/wallet']) {
        await page.goto(view, { waitUntil: 'domcontentloaded' });
        await page.getByRole('button', { name: 'Open menu' }).click();

        const sidebar = page.getByTestId('site-nav-mobile-sidebar');
        await expect(sidebar).toBeVisible();
        await expect(sidebar.getByRole('link', { name: 'Wallet', exact: true })).toBeVisible();
        await expect(sidebar.getByRole('link', { name: 'Orders', exact: true })).toBeVisible();
        await expect(sidebar.getByRole('link', { name: 'My Profile', exact: true })).toBeVisible();
        await expect(sidebar.getByRole('link', { name: 'Administration', exact: true })).toBeHidden();

        await page.getByRole('button', { name: 'Close menu' }).click();
        await expect(sidebar).toBeHidden();
    }
});

test('the menu button shows the role-specific sidebar for a privileged account', async ({ page }) => {
    await page.setViewportSize({ width: 390, height: 844 });
    await webLogin(page, SUPER, '/admin/dashboard');

    await page.goto('/products', { waitUntil: 'domcontentloaded' });
    await page.getByRole('button', { name: 'Open menu' }).click();

    const sidebar = page.getByTestId('site-nav-mobile-sidebar');
    await expect(sidebar).toBeVisible();
    await expect(sidebar.getByRole('link', { name: 'Administration', exact: true })).toBeVisible();
    await expect(sidebar.getByRole('link', { name: 'My Profile', exact: true })).toBeVisible();
});

test('a vendor sees the vendor workspace in the menu', async ({ page }) => {
    await page.setViewportSize({ width: 390, height: 844 });
    await webLogin(page, VENDOR, '/vendor');

    await page.goto('/products', { waitUntil: 'domcontentloaded' });
    await page.getByRole('button', { name: 'Open menu' }).click();

    const sidebar = page.getByTestId('site-nav-mobile-sidebar');
    await expect(sidebar).toBeVisible();
    await expect(sidebar.getByRole('link', { name: 'Vendor Portal', exact: true })).toBeVisible();
    await expect(sidebar.getByRole('link', { name: 'Vendor Orders', exact: true })).toBeVisible();
    // vendor_admin also holds an admin-console role, so the admin entry is offered too.
    await expect(sidebar.getByRole('link', { name: 'Administration', exact: true })).toBeVisible();
});
