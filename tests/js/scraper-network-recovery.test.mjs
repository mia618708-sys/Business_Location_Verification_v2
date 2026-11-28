import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';
import vm from 'node:vm';

function loadScraperTestHooks(fetchImplementation = async () => {
    throw new Error('Fetch implementation was not configured for this test.');
}) {
    const source = readFileSync(
        new URL('../../extension/palu-maps-extension/content.js', import.meta.url),
        'utf8',
    ).replace('const CONNECTION_RETRY_DELAY_MS = 5000;', 'const CONNECTION_RETRY_DELAY_MS = 1;');
    const instrumentedSource = source.replace(
        'setTimeout(injectFloatingUI, 1000);',
        `globalThis.__paluScraperTestHooks = {
            classifyScraperFailure: typeof classifyScraperFailure === 'function'
                ? classifyScraperFailure
                : null,
            waitForApiConnection: typeof waitForApiConnection === 'function'
                ? waitForApiConnection
                : null,
            setRunning(value) { isRunning = value; },
            isWaitingForConnection() { return isWaitingForConnection; },
        };`,
    );
    const context = {
        AbortController,
        clearTimeout,
        console: { log() {}, error() {} },
        document: { getElementById() { return null; } },
        chrome: {
            storage: {
                local: {
                    async get(key) {
                        return key === 'palu_scraper_token'
                            ? { palu_scraper_token: 'extension-test-token' }
                            : {};
                    },
                    async remove() {},
                    async set() {},
                },
            },
        },
        fetch: fetchImplementation,
        localStorage: { getItem() { return null; }, setItem() {} },
        navigator: { onLine: true },
        setTimeout,
    };

    vm.runInNewContext(instrumentedSource, context);

    return context.__paluScraperTestHooks;
}

test('network and temporary server failures pause the current scraper item', () => {
    const { classifyScraperFailure } = loadScraperTestHooks();

    assert.equal(typeof classifyScraperFailure, 'function');
    assert.equal(classifyScraperFailure({ name: 'TypeError', message: 'Failed to fetch' }, true), 'retry');
    assert.equal(classifyScraperFailure({ name: 'AbortError', message: 'Request timed out' }, true), 'retry');
    assert.equal(classifyScraperFailure({ status: 429, message: 'Too Many Requests' }, true), 'retry');
    assert.equal(classifyScraperFailure({ status: 503, message: 'Service Unavailable' }, true), 'retry');
    assert.equal(classifyScraperFailure(new Error('Apa pun'), false), 'retry');
});

test('data and Google Maps extraction failures advance as permanent failures', () => {
    const { classifyScraperFailure } = loadScraperTestHooks();

    assert.equal(classifyScraperFailure({ status: 422, message: 'Data tidak valid' }, true), 'fail');
    assert.equal(classifyScraperFailure(new Error('Elemen input Google Maps tidak ditemukan.'), true), 'fail');
});

test('connection recovery retries automatically and detects a response saved before disconnect', async () => {
    let attempts = 0;
    const hooks = loadScraperTestHooks(async () => {
        attempts++;

        if (attempts === 1) {
            throw new TypeError('Failed to fetch');
        }

        return {
            ok: true,
            status: 200,
            async json() {
                return { success: true, data: { items: [] } };
            },
        };
    });
    hooks.setRunning(true);

    const recovery = await hooks.waitForApiConnection('https://example.test', 197);

    assert.equal(attempts, 2);
    assert.equal(recovery.alreadyStored, true);
    assert.equal(hooks.isWaitingForConnection(), false);
});
