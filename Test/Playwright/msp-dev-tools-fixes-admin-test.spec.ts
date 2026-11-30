import {
    test,
    expect,
    acquireLock,
    releaseLock,
    configureDevTools,
    disableDevTools,
    loginAsAdmin,
    getDevTools,
    getDevToolsScripts,
    getScriptSrc,
    adminPath,
    isDeveloperMode,
    expectNoDevTools,
    LUMA_THEME,
} from './lib/msp-dev-tools';

test.describe('MSP DevTools fixes (Admin)', function () {
    test.beforeEach(async function () {
        await acquireLock();
    });

    test.afterEach(async function ({page}) {
        try {
            await disableDevTools(page, LUMA_THEME);
        } finally {
            releaseLock();
        }
    });

    test('injects the DevTools payload into the admin dashboard', async function ({page}) {
        test.skip(!isDeveloperMode(), 'DevTools only injects in developer mode');

        await configureDevTools(page, LUMA_THEME, {adminUser: true});
        await loginAsAdmin(page);

        const response = await page.goto('/' + adminPath() + '/admin/dashboard/');
        expect(response?.status(), 'Status of admin dashboard').toBe(200);
        await page.waitForLoadState('load');

        const html = await response!.text();
        expect(html).toMatch(/window\.mspDevTools\["_protocol"\] = 3;<\/script><\/body>/i);
        expect((await getDevTools(page))?._protocol, 'DevTools script was executed').toBe(3);

        const scripts = await getDevToolsScripts(page);
        expect(scripts).toHaveLength(1);

        const headerNames = (await response!.headersArray()).map(header => header.name.toLowerCase());
        const headerName = headerNames.includes('content-security-policy')
            ? 'content-security-policy'
            : 'content-security-policy-report-only';
        const scriptSrc = await getScriptSrc(response!, headerName);

        // Magento only adds nonces to the policy when 'unsafe-inline' is not allowed
        if (!scriptSrc.includes("'unsafe-inline'")) {
            expect(scripts[0].nonce, 'Nonce of DevTools script').not.toBe('');
            expect(scriptSrc).toContain(`'nonce-${scripts[0].nonce}'`);
        }
    });

    test('does not inject into the admin outside developer mode', async function ({page}) {
        test.skip(isDeveloperMode(), 'Only applies outside developer mode');

        await configureDevTools(page, LUMA_THEME, {adminUser: true});
        await loginAsAdmin(page);

        const response = await page.goto('/' + adminPath() + '/admin/dashboard/');
        expect(response?.status(), 'Status of admin dashboard').toBe(200);

        expectNoDevTools(await response!.text());
        expect(await getDevTools(page)).toBeNull();
    });
});
