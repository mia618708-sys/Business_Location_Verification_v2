import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';
import vm from 'node:vm';

function loadQueryPolicyHooks() {
    const source = readFileSync(
        new URL('../../extension/palu-maps-extension/content.js', import.meta.url),
        'utf8',
    );
    const instrumentedSource = source.replace(
        'setTimeout(injectFloatingUI, 1000);',
        `globalThis.__queryPolicyHooks = {
            cleanPlaceQuery,
            selectUniqueStrongResult,
        };`,
    );
    const context = {
        console: { log() {}, error() {} },
        localStorage: { getItem() { return null; }, setItem() {} },
        navigator: { onLine: true },
    };

    vm.runInNewContext(instrumentedSource, context);

    return context.__queryPolicyHooks;
}

test('query policy preserves Stifa and appends Palu only when enabled', () => {
    const { cleanPlaceQuery } = loadQueryPolicyHooks();

    assert.equal(cleanPlaceQuery('Apotek Stifa', true), 'Apotek Stifa Palu');
    assert.equal(cleanPlaceQuery('Apotek Stifa', false), 'Apotek Stifa');
    assert.equal(cleanPlaceQuery('CV. Maju Bersama', true), 'Maju Bersama Palu');
});

test('unique strong result selects the matching title instead of the first card', () => {
    const { selectUniqueStrongResult } = loadQueryPolicyHooks();
    const candidates = [
        { title: 'APOTEK SURYA', id: 1 },
        { title: 'Apotek Stifa', id: 2 },
        { title: 'Apotek Cemerlang', id: 3 },
    ];

    assert.equal(selectUniqueStrongResult('Apotek Stifa', candidates)?.id, 2);
});

test('result selection stays manual when there is no unique exact identity match', () => {
    const { selectUniqueStrongResult } = loadQueryPolicyHooks();

    assert.equal(selectUniqueStrongResult('Apotek Stifa', [
        { title: 'Apotek Stifa Cabang Barat', id: 1 },
        { title: 'Apotek Stifa Cabang Timur', id: 2 },
    ]), null);
    assert.equal(selectUniqueStrongResult('Apotek Stifa', [
        { title: 'Apotek Stifa', id: 1 },
        { title: 'Apotek Stifa', id: 2 },
    ]), null);
});

test('extension exposes a persisted append-Palu checkbox', () => {
    const source = readFileSync(
        new URL('../../extension/palu-maps-extension/content.js', import.meta.url),
        'utf8',
    );

    assert.match(source, /palu_scraper_append_palu/);
    assert.match(source, /id="palu-append-palu-checkbox"/);
    assert.match(source, /chrome\.storage\.local\.set/);
});
