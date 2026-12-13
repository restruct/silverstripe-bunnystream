import { test, expect, field, openHolder } from './support';

// #3: the module's copy is English by default and translated per CMS locale. Here the admin's own
// locale is switched to Dutch (a fixture route; the profile form would need a sudo-mode password
// check first), and back to English at the end, also when an expectation fails, so the other
// specs keep their English CMS.
// Dutch comes from lang/nl.yml (PHP) and client/dist/lang/nl.js (the upload field's script).

async function setLocale(page: import('@playwright/test').Page, locale: string): Promise<void> {
    // Fixture route (tests/browser/fixtures/BnBLocaleController): sets the logged-in member's Locale.
    const response = await page.request.get(`/bnb-browser-locale/${locale}`);
    expect(response.status(), `locale ${locale} set`).toBe(200);
}

// Back to English after the spec, even when it failed or timed out (a finally block inside the
// spec does not run once the spec's own timeout has hit).
test.afterEach(async ({ page }) => {
    await setLocale(page, 'en_US');
});

test('with a Dutch CMS locale the module speaks Dutch, script messages included', async ({ page, allowConsoleError }) => {
    allowConsoleError(/status of 400 .*\/createUpload/);
    await setLocale(page, 'nl_NL');
    await page.goto('/admin/videos');
    const row = page.locator('#Form_EditForm tr.ss-gridfield-item', { hasText: 'Ready video' });
    await expect(row.locator('td.col-StatusLabel')).toHaveText('Gereed');
    await expect(page.locator('.cms-menu')).toContainText("Video's");

    // The script's dictionary: a refused upload (token removed on the way) reports in Dutch.
    await page.route(/\/field\/BunnyVideoID\/createUpload/, (route) => {
        const url = new URL(route.request().url());
        url.searchParams.delete('SecurityID');
        return route.continue({ url: url.toString() });
    });
    await openHolder(page, 'Refused upload');
    const f = field(page);
    await expect(f.button).toHaveText('Video uploaden');
    await f.file.setInputFiles({ name: 'clip.mp4', mimeType: 'video/mp4', buffer: Buffer.from('not really a video') });
    await f.button.click();
    // Only client/dist/lang/nl.js has this text: without it the script falls back to English.
    await expect(f.status).toContainText('beveiligingstoken ontbreekt of is verlopen');
});
