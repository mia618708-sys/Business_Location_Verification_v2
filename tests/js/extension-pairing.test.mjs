import assert from 'node:assert/strict';
import { existsSync, readFileSync } from 'node:fs';
import test from 'node:test';

const content = readFileSync(new URL('../../extension/palu-maps-extension/content.js', import.meta.url), 'utf8');
const popup = readFileSync(new URL('../../extension/palu-maps-extension/popup.html', import.meta.url), 'utf8');
const manifest = JSON.parse(readFileSync(new URL('../../extension/palu-maps-extension/manifest.json', import.meta.url), 'utf8'));

test('extension authenticates bridge calls through shared Chrome storage', () => {
  assert.match(content, /chrome\.storage\.local/);
  assert.match(content, /Authorization:\s*`Bearer \$\{token\}`/);
  assert.doesNotMatch(content, /localStorage\.setItem\([^)]*token/);
  assert.match(content, /EXTENSION_NOT_PAIRED/);
});

test('manifest and popup use a narrow external-script pairing client', () => {
  assert.equal(manifest.version, '2.4.1');
  assert.match(content, /Extension v\$\{EXTENSION_VERSION\}/);
  assert.equal(manifest.host_permissions.includes('*://*/*'), false);
  assert.match(popup, /popup\.js/);
  assert.doesNotMatch(popup, /<script>[\s\S]*<\/script>/);
});

test('every content script declared by the manifest exists in the extension package', () => {
  for (const script of manifest.content_scripts.flatMap((entry) => entry.js)) {
    const scriptUrl = new URL(`../../extension/palu-maps-extension/${script}`, import.meta.url);
    assert.equal(existsSync(scriptUrl), true, `missing manifest content script: ${script}`);
  }
});
