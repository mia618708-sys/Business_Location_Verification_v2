import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';
import vm from 'node:vm';

function loadCoordinateExtractor() {
    const source = readFileSync(
        new URL('../../extension/palu-maps-extension/content.js', import.meta.url),
        'utf8',
    );
    const instrumentedSource = source.replace(
        'setTimeout(injectFloatingUI, 1000);',
        `globalThis.__coordinateExtractor = typeof extractPreciseCoordinatesFromGoogleMapsUrl === 'function'
            ? extractPreciseCoordinatesFromGoogleMapsUrl
            : null;`,
    );
    const context = {
        console: { log() {}, error() {} },
        localStorage: { getItem() { return null; }, setItem() {} },
        navigator: { onLine: true },
    };

    vm.runInNewContext(instrumentedSource, context);

    return context.__coordinateExtractor;
}

test('extracts the Google Place pin and ignores the map viewport coordinate', () => {
    const extractCoordinates = loadCoordinateExtractor();
    const url = 'https://www.google.com/maps/place/Cuci+Motor+Komplit+Depi/@-0.8850717,119.87051,15z/data=!4m6!3m5!1s0x2d8bedcecaea5b39:0x91d3aa6139f72b70!8m2!3d-0.8901185!4d119.8642892!16s%2Fg%2F11h_82gzjr';

    assert.equal(typeof extractCoordinates, 'function');
    const coordinates = extractCoordinates(url);
    assert.equal(coordinates.latitude, -0.8901185);
    assert.equal(coordinates.longitude, 119.8642892);
});

test('does not treat an at-coordinate as a precise place coordinate', () => {
    const extractCoordinates = loadCoordinateExtractor();

    assert.equal(extractCoordinates('https://www.google.com/maps/@-0.8850717,119.87051,15z'), null);
});
