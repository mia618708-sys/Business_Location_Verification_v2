import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';

const projectFile = (relativePath) => new URL(`../../${relativePath}`, import.meta.url);

test('import commit exposes persisted progress and prevents duplicate submission while active', () => {
  const page = readFileSync(projectFile('resources/js/pages/ImportsPage.vue'), 'utf8');

  assert.match(page, /committingImportId/);
  assert.match(page, /commitProgress\.percentage/);
  assert.match(page, /commitProgress\.committedCount/);
  assert.match(page, /commitProgress\.totalCount/);
  assert.match(page, /\['PREVIEWED', 'PARSED', 'COMMITTING'\]/);
  assert.match(page, /Lanjutkan Commit/);
  assert.match(page, /aria-live="polite"/);
  assert.match(page, /Memproses commit ke database/);
  assert.match(page, /:disabled="committingImportId !== null"/);
});

test('import commit lets the operator select a per-request chunk size from 200 through 5000', () => {
  const page = readFileSync(projectFile('resources/js/pages/ImportsPage.vue'), 'utf8');

  assert.match(page, /v-model\.number="commitChunkSize"/);
  assert.match(page, /min="200"/);
  assert.match(page, /max="5000"/);
  assert.match(page, /Baris per request/);
  assert.match(page, /chunk_size: commitChunkSize\.value/);
  assert.match(page, /Risiko timeout meningkat/);
});
