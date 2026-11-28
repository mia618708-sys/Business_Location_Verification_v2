import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';

const page = readFileSync(new URL('../../resources/js/pages/DuplicatesPage.vue', import.meta.url), 'utf8');

test('duplicate page presents the API pending total instead of the first page length', () => {
  assert.match(page, /pendingCount\.value = Number\(res\.data\.meta\.pending_count/);
  assert.match(page, /\{\{ pendingCount\.toLocaleString\('id-ID'\) \}\} Pasang/);
  assert.match(page, /currentPosition/);
  assert.match(page, /loadPreviousDuplicate/);
  assert.match(page, /loadNextDuplicate/);
});

test('duplicate rescan loops over bounded server chunks and displays persisted progress', () => {
  assert.match(page, /scanProgress\.percentage/);
  assert.match(page, /after_id: scanCursor\.value/);
  assert.match(page, /chunk_size: 25/);
  assert.match(page, /progress\.complete/);
  assert.match(page, /Pemindaian duplikasi sedang berjalan/);
});
