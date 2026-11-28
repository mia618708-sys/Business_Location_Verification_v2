import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';

test('scraper page creates expiring one-time codes and can revoke paired devices', () => {
  const page = readFileSync(new URL('../../resources/js/pages/ScraperAssistantPage.vue', import.meta.url), 'utf8');

  assert.match(page, /\/search-assistant\/pairings/);
  assert.match(page, /Hubungkan Extension/);
  assert.match(page, /5 menit/);
  assert.match(page, /revokePairing/);
  assert.doesNotMatch(page, /localStorage.*pairing/i);
});

test('extension download buttons use the authenticated browser download flow', () => {
  const scraperPage = readFileSync(new URL('../../resources/js/pages/ScraperAssistantPage.vue', import.meta.url), 'utf8');
  const documentationPage = readFileSync(new URL('../../resources/js/pages/DocumentationPage.vue', import.meta.url), 'utf8');

  for (const page of [scraperPage, documentationPage]) {
    assert.match(page, /@click="downloadExtension"/);
    assert.match(page, /downloadAuthenticatedExtension/);
    assert.doesNotMatch(page, /href="\/api\/v1\/search-assistant\/download-extension-zip"/);
  }
});
