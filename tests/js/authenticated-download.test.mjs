import assert from 'node:assert/strict';
import test from 'node:test';

test('extension ZIP is fetched through the authenticated API client before browser download', async () => {
  const downloadModule = await import('../../resources/js/utils/authenticatedDownload.ts').catch(() => ({}));

  assert.equal(typeof downloadModule.downloadAuthenticatedExtension, 'function');

  const archive = new Blob(['extension archive'], { type: 'application/zip' });
  const requests = [];
  const browserEvents = [];
  const httpClient = {
    async get(url, config) {
      requests.push({ url, config });

      return { data: archive };
    },
  };
  const browser = {
    createObjectUrl(blob) {
      browserEvents.push(['create', blob]);

      return 'blob:authenticated-extension';
    },
    download(url, filename) {
      browserEvents.push(['download', url, filename]);
    },
    revokeObjectUrl(url) {
      browserEvents.push(['revoke', url]);
    },
  };

  await downloadModule.downloadAuthenticatedExtension(httpClient, browser);

  assert.deepEqual(requests, [{
    url: '/search-assistant/download-extension-zip',
    config: { responseType: 'blob' },
  }]);
  assert.deepEqual(browserEvents, [
    ['create', archive],
    ['download', 'blob:authenticated-extension', 'palu-maps-extension.zip'],
    ['revoke', 'blob:authenticated-extension'],
  ]);
});
