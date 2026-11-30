import {test, expect, Page, Response} from '@playwright/test';
import {mkdirSync, readFileSync, rmSync, statSync} from 'fs';
import {tmpdir} from 'os';
import {join} from 'path';

export const HYVA_THEME = 'Hyva/default-csp';
export const LUMA_THEME = 'Magento/luma';

/**
 * The browser reaches Magento via localhost in CI and via a Docker network locally
 */
export const ALLOWED_RANGES = '127.0.0.1,::1,10.0.0.0/8,172.16.0.0/12,192.168.0.0/16';

export const DISALLOWED_RANGES = '203.0.113.1';

export const ADMIN_USER = {
    username: 'mspdevtoolsfixes_admin',
    password: process.env.MSPDEVTOOLSFIXES_ADMIN_PASSWORD || 'MspDevT00ls-Test-123!',
    email: 'mspdevtoolsfixes_admin@example.com',
    firstname: 'MspDevToolsFixes',
    lastname: 'Test',
    resources: [
        'Magento_Backend::admin',
        'Magento_Backend::dashboard',
    ],
};

export const adminPath = (): string => (process.env.ADMIN_PATH ?? '').trim().replace(/^\/+|\/+$/g, '') || 'admin';

export type DevToolsOptions = {
    enabled?: boolean;
    ranges?: string;
    enforceCsp?: boolean;
    adminUser?: boolean;
};

const token = () => process.env.TEST_TOKEN ?? '';

/**
 * DevTools only injects in developer mode, while some environments run Playwright in production mode
 */
export function isDeveloperMode(): boolean {
    const envFile = join(process.env.MAGENTO_ROOT ?? process.cwd(), 'app', 'etc', 'env.php');
    try {
        const match = readFileSync(envFile, 'utf8').match(/['"]MAGE_MODE['"]\s*=>\s*['"](\w+)['"]/);
        return match?.[1] === 'developer';
    } catch (error) {
        return false;
    }
}
const lockDir = join(tmpdir(), 'yireo-msp-dev-tools-fixes-playwright.lock');
const staleLockMs = 5 * 60 * 1000;

/**
 * DevTools is configured globally, so tests running in different workers must never overlap
 */
export async function acquireLock(): Promise<void> {
    const deadline = Date.now() + 120000;
    while (true) {
        try {
            mkdirSync(lockDir);
            return;
        } catch (error: any) {
            if (error.code !== 'EEXIST') {
                throw error;
            }
        }

        try {
            if (Date.now() - statSync(lockDir).mtimeMs > staleLockMs) {
                rmSync(lockDir, {recursive: true, force: true});
                continue;
            }
        } catch (error) {
            continue;
        }

        if (Date.now() > deadline) {
            throw new Error(`Could not acquire lock ${lockDir}`);
        }

        await new Promise(resolve => setTimeout(resolve, 250));
    }
}

export function releaseLock(): void {
    rmSync(lockDir, {recursive: true, force: true});
}

/**
 * Configure DevTools and the theme via the Loki_FunctionalTests configure endpoint
 *
 * The endpoint resets the theme to Magento/luma when `theme` is missing, so the theme is passed with every call.
 */
export async function configureDevTools(page: Page, theme: string, options: DevToolsOptions = {}) {
    const config: Record<string, any> = {
        'msp_devtools/general/enabled': options.enabled === false ? 0 : 1,
        'msp_devtools/general/authorized_ranges': options.ranges ?? ALLOWED_RANGES,
        'csp/mode/storefront/report_only': options.enforceCsp ? 0 : 1,
        'csp/policies/storefront/scripts/inline': options.enforceCsp ? 0 : 1,
    };

    const payload: Record<string, any> = {theme, config};
    if (options.adminUser) {
        payload.adminUser = ADMIN_USER;
    }

    const response = await page.request.post('/loki_functional_tests/index/configure?token=' + encodeURIComponent(token()), {
        form: {config: JSON.stringify(payload)},
    });

    const body = await response.text();
    let data: any;
    try {
        data = JSON.parse(body);
    } catch (error) {
        throw new Error(`Configure endpoint returned no JSON (status ${response.status()}): ${body.slice(0, 500)}`);
    }

    if (data.error) {
        throw new Error('Configure error: ' + data.error);
    }

    const themeErrors: string[] = data.result?.theme?.errors ?? [];
    test.skip(themeErrors.some(error => error.includes('not found')), `Theme "${theme}" is not installed`);
    expect(themeErrors, 'Configure theme errors').toEqual([]);

    const userErrors: string[] = (data.result?.adminUser ?? []).flatMap((result: any) => result.errors ?? []);
    expect(userErrors, 'Configure admin user errors').toEqual([]);
}

export async function disableDevTools(page: Page, theme: string) {
    await configureDevTools(page, theme, {enabled: false});
}

/**
 * Open a page with a unique parameter, so the Full Page Cache is bypassed
 */
export async function openPage(page: Page, path: string = '/', query: Record<string, string> = {}): Promise<{response: Response, html: string}> {
    const url = new URL(path, 'http://localhost');
    url.searchParams.set('msp_dev_tools_fixes', Date.now() + '' + Math.random());
    for (const [name, value] of Object.entries(query)) {
        url.searchParams.set(name, value);
    }

    const response = await page.goto(url.pathname + url.search);
    expect(response, 'Response of ' + path).not.toBeNull();
    expect(response!.status(), 'Status of ' + path).toBe(200);
    await page.waitForLoadState('load');

    return {response: response!, html: await response!.text()};
}

export async function getDevToolsScripts(page: Page): Promise<{content: string, nonce: string}[]> {
    return page.evaluate(() => Array.from(document.querySelectorAll('script'))
        .filter(script => (script.textContent ?? '').includes('window.mspDevTools["_protocol"]'))
        .map(script => ({content: script.textContent ?? '', nonce: script.nonce})));
}

export async function getDevTools(page: Page): Promise<any> {
    return page.evaluate(() => (window as any).mspDevTools ?? null);
}

export function getDevToolsValue(devTools: any, section: string, id: string): any {
    const item = (devTools?.[section] ?? []).find((entry: any) => entry.id === id);
    return item?.value;
}

/**
 * Assert that the DevTools script is the last thing before </body> in the raw HTML
 */
export function expectScriptBeforeBodyEnd(html: string) {
    expect(html.match(/window\.mspDevTools\["_protocol"\]/g) ?? [], 'Number of DevTools scripts').toHaveLength(1);
    expect(html).toMatch(/window\.mspDevTools\["_protocol"\] = 3;<\/script><\/body>/i);
}

export function expectNoDevTools(html: string) {
    expect(html).not.toContain('window.mspDevTools');
    expect(html).not.toContain('START_MSPDEV');
}

export async function getScriptSrc(response: Response, headerName: string): Promise<string> {
    const policies = (await response.headersArray())
        .filter(header => header.name.toLowerCase() === headerName)
        .map(header => header.value);
    expect(policies.length, headerName + ' header').toBeGreaterThan(0);

    return policies.join(';')
        .split(';')
        .map(directive => directive.trim())
        .filter(directive => directive.startsWith('script-src '))
        .join(' ');
}

export async function loginAsAdmin(page: Page) {
    await page.goto('/' + adminPath() + '/');

    const usernameField = page.locator('#username');
    if (await usernameField.count() === 0) {
        return;
    }

    await usernameField.fill(ADMIN_USER.username);
    await page.locator('#login').fill(ADMIN_USER.password);
    await page.locator('.action-login').click();
    await expect(page.locator('#username'), 'Admin login failed').toHaveCount(0);
}

export {test, expect};
