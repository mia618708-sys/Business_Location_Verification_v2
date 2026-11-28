import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';
import vm from 'node:vm';

const contentPath = new URL('../../extension/palu-maps-extension/content.js', import.meta.url);
const manifestPath = new URL('../../extension/palu-maps-extension/manifest.json', import.meta.url);

function loadAmbiguityModeHook() {
    const source = readFileSync(contentPath, 'utf8');
    const instrumentedSource = source.replace(
        'setTimeout(injectFloatingUI, 1000);',
        `globalThis.__resolveAmbiguousHandling = typeof resolveAmbiguousHandling === 'function'
            ? resolveAmbiguousHandling
            : null;`,
    );
    const context = {
        console: { log() {}, error() {} },
        localStorage: { getItem() { return null; }, setItem() {} },
        navigator: { onLine: true },
    };

    vm.runInNewContext(instrumentedSource, context);

    return context.__resolveAmbiguousHandling;
}

test('manual ambiguity mode pauses only when the operator enables it', () => {
    const resolveAmbiguousHandling = loadAmbiguityModeHook();

    assert.equal(typeof resolveAmbiguousHandling, 'function');
    assert.equal(resolveAmbiguousHandling(true), 'PAUSE_FOR_MANUAL');
    assert.equal(resolveAmbiguousHandling(false), 'SKIP_UNATTENDED');
});

test('manual ambiguity preference is exposed and persisted by the extension UI', () => {
    const source = readFileSync(contentPath, 'utf8');

    assert.match(source, /palu_scraper_manual_ambiguity/);
    assert.match(source, /id="palu-manual-ambiguity-checkbox"/);
    assert.match(source, /chrome\.storage\.local\.set\(\{ \[MANUAL_AMBIGUITY_KEY\]/);
});

test('the unattended ambiguity path never reports the item as No Coord', () => {
    const source = readFileSync(contentPath, 'utf8');

    assert.match(source, /Dilewati otomatis.*tidak dihitung No Coord/);
    assert.match(source, /deferredAmbiguousBusinessIds\.add/);
});

test('extension package is visibly versioned as 2.2.0', () => {
    const manifest = JSON.parse(readFileSync(manifestPath, 'utf8'));
    const source = readFileSync(contentPath, 'utf8');

    assert.equal(manifest.version, '2.2.0');
    assert.match(source, /const EXTENSION_VERSION = '2\.2\.0';/);
});
