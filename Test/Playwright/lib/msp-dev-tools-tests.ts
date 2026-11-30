import {
    test,
    expect,
    acquireLock,
    releaseLock,
    configureDevTools,
    disableDevTools,
    openPage,
    getDevTools,
    getDevToolsValue,
    getDevToolsScripts,
    getScriptSrc,
    expectScriptBeforeBodyEnd,
    expectNoDevTools,
    isDeveloperMode,
    ALLOWED_RANGES,
    DISALLOWED_RANGES,
} from './msp-dev-tools';

function skipUnlessDeveloperMode() {
    test.skip(!isDeveloperMode(), 'DevTools only injects in developer mode');
}

/**
 * Shared test cases for Luma and Hyva, so both themes are covered with the very same assertions
 */
export function defineMspDevToolsFixesTests(theme: string) {
    test.beforeEach(async function () {
        await acquireLock();
    });

    test.afterEach(async function ({page}) {
        try {
            await disableDevTools(page, theme);
        } finally {
            releaseLock();
        }
    });

    test('injects the DevTools payload right before </body>', async function ({page}) {
        skipUnlessDeveloperMode();
        const pageErrors: Error[] = [];
        page.on('pageerror', error => pageErrors.push(error));

        await configureDevTools(page, theme);
        const {html} = await openPage(page);

        expectScriptBeforeBodyEnd(html);
        expect(await getDevToolsScripts(page)).toHaveLength(1);

        const devTools = await getDevTools(page);
        expect(devTools?._protocol).toBe(3);
        expect(getDevToolsValue(devTools, 'design', 'theme_code')).toBe(theme);
        expect(pageErrors).toEqual([]);
    });

    test('adds the CSP nonce of the DevTools script to an enforced policy', async function ({page}) {
        skipUnlessDeveloperMode();
        const violations: string[] = [];
        page.on('console', message => {
            if (message.text().includes('Content Security Policy') && message.text().includes('mspDevTools')) {
                violations.push(message.text());
            }
        });

        await configureDevTools(page, theme, {enforceCsp: true});
        const {response} = await openPage(page);

        const scripts = await getDevToolsScripts(page);
        expect(scripts).toHaveLength(1);
        expect(scripts[0].nonce, 'Nonce of DevTools script').not.toBe('');

        const scriptSrc = await getScriptSrc(response, 'content-security-policy');
        expect(scriptSrc).toContain(`'nonce-${scripts[0].nonce}'`);
        expect((await getDevTools(page))?._protocol, 'DevTools script was executed').toBe(3);
        expect(violations).toEqual([]);
    });

    test('sends no-cache headers while injecting', async function ({page}) {
        skipUnlessDeveloperMode();
        await configureDevTools(page, theme);
        const {response} = await openPage(page);

        expect(response.headers()['cache-control'] ?? '').toContain('no-store');
    });

    test('masks sensitive request values in the payload', async function ({page}) {
        skipUnlessDeveloperMode();
        await configureDevTools(page, theme);
        await openPage(page, '/', {password: 'secret123', q: 'shoes'});

        const scripts = await getDevToolsScripts(page);
        expect(scripts).toHaveLength(1);
        expect(scripts[0].content).not.toContain('secret123');

        const request = getDevToolsValue(await getDevTools(page), 'general', 'request');
        expect(request.password).toBe('***');
        expect(request.q).toBe('shoes');
    });

    test('does not execute markup from the request inside the payload', async function ({page}) {
        skipUnlessDeveloperMode();
        await configureDevTools(page, theme);
        const payload = '</script><script>window.mspDevToolsXss=1</script><!--';
        const {html} = await openPage(page, '/', {q: payload});

        expectScriptBeforeBodyEnd(html);
        expect(await page.evaluate(() => (window as any).mspDevToolsXss)).toBeUndefined();
        expect(getDevToolsValue(await getDevTools(page), 'general', 'request').q).toBe(payload);
    });

    test('does not inject into JSON requests and responses', async function ({page}) {
        await configureDevTools(page, theme);

        const jsonRequest = await page.request.get('/?msp_dev_tools_fixes=' + Date.now(), {
            headers: {Accept: 'application/json'},
        });
        expectNoDevTools(await jsonRequest.text());

        const jsonResponse = await page.request.get('/customer/section/load/?sections=cart&_=' + Date.now());
        expect(jsonResponse.headers()['content-type']).toContain('application/json');
        const body = await jsonResponse.text();
        expectNoDevTools(body);
        expect(() => JSON.parse(body)).not.toThrow();
    });

    const inactiveCases: {name: string, enabled: boolean, ranges: string}[] = [
        {name: 'the IP is not allowed', enabled: true, ranges: DISALLOWED_RANGES},
        {name: 'all IPs are allowed', enabled: true, ranges: '0.0.0.0/0'},
        {name: 'DevTools is disabled', enabled: false, ranges: ALLOWED_RANGES},
    ];

    for (const inactiveCase of inactiveCases) {
        test(`does not inject when ${inactiveCase.name}`, async function ({page}) {
            await configureDevTools(page, theme, {enabled: inactiveCase.enabled, ranges: inactiveCase.ranges});
            const {html} = await openPage(page);

            expectNoDevTools(html);
            expect(await getDevTools(page)).toBeNull();
        });
    }

    test('keeps working with IPv6 ranges and invalid netmasks in the allowlist', async function ({page}) {
        skipUnlessDeveloperMode();
        await configureDevTools(page, theme, {ranges: '2001:db8::/48,10.0.0.0/abc,10.0.0.0/33,' + ALLOWED_RANGES});
        const {html} = await openPage(page);

        expectScriptBeforeBodyEnd(html);
    });

    test('does not inject outside developer mode, even for an allowed IP', async function ({page}) {
        test.skip(isDeveloperMode(), 'Only applies outside developer mode');

        await configureDevTools(page, theme);
        const {html} = await openPage(page);

        expectNoDevTools(html);
        expect(await getDevTools(page)).toBeNull();
    });
}
