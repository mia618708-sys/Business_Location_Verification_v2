import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';
import vm from 'node:vm';

function loadObservationClassifier() {
    const source = readFileSync(
        new URL('../../extension/palu-maps-extension/content.js', import.meta.url),
        'utf8',
    );
    const instrumentedSource = source.replace(
        'setTimeout(injectFloatingUI, 1000);',
        `globalThis.__observationClassifier = typeof classifyObservationSnapshot === 'function'
            ? classifyObservationSnapshot
            : null;`,
    );
    const context = {
        console: { log() {}, error() {} },
        localStorage: { getItem() { return null; }, setItem() {} },
        navigator: { onLine: true },
    };

    vm.runInNewContext(instrumentedSource, context);

    return context.__observationClassifier;
}

test('accepts a direct place only when Google Maps supplied a real title and precise pin', () => {
    const classify = loadObservationClassifier();

    assert.equal(typeof classify, 'function');
    assert.equal(classify({
        isDirections: false,
        hasResultFeed: false,
        title: 'Cuci Motor Komplit Depi',
        coordinates: { latitude: -0.8901185, longitude: 119.8642892 },
        transitioned: true,
    }), 'DIRECT_PLACE');
});

test('classifies result lists as ambiguous instead of selecting the first card', () => {
    const classify = loadObservationClassifier();

    assert.equal(classify({
        isDirections: false,
        hasResultFeed: true,
        title: '',
        coordinates: null,
        transitioned: true,
    }), 'AMBIGUOUS_RESULTS');
});

test('rejects stale, directions, and missing-title observations', () => {
    const classify = loadObservationClassifier();

    assert.equal(classify({
        isDirections: false,
        hasResultFeed: false,
        title: 'Tempat Sebelumnya',
        coordinates: { latitude: -0.89, longitude: 119.86 },
        transitioned: false,
    }), 'RETRYABLE_STALE');
    assert.equal(classify({
        isDirections: true,
        hasResultFeed: false,
        title: 'Tempat',
        coordinates: { latitude: -0.89, longitude: 119.86 },
        transitioned: true,
    }), 'RETRYABLE_STALE');
    assert.equal(classify({
        isDirections: false,
        hasResultFeed: false,
        title: '',
        coordinates: { latitude: -0.89, longitude: 119.86 },
        transitioned: true,
    }), 'RETRYABLE_STALE');
});

test('canonical extension never auto-clicks a result or substitutes the query for the title', () => {
    const source = readFileSync(
        new URL('../../extension/palu-maps-extension/content.js', import.meta.url),
        'utf8',
    );

    assert.doesNotMatch(source, /firstResultCard\.click\(\)/);
    assert.doesNotMatch(source, /:\s*fallbackTitle\s*;/);
});
