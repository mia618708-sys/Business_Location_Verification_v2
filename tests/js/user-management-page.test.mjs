import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';

test('user management is permission protected and follows documentation in navigation', () => {
  const layout = readFileSync(new URL('../../resources/js/layouts/AppLayout.vue', import.meta.url), 'utf8');
  const router = readFileSync(new URL('../../resources/js/router/index.ts', import.meta.url), 'utf8');

  assert.ok(layout.indexOf("to: '/users'") > layout.indexOf("to: '/documentation'"));
  assert.match(layout, /users\.manage/);
  assert.match(router, /path: '\/users'[\s\S]*permission: 'users\.manage'/);
});

test('page supports account filters, lifecycle actions, and one-time credential handling', () => {
  const page = readFileSync(new URL('../../resources/js/pages/UsersPage.vue', import.meta.url), 'utf8');

  for (const requiredText of ['Cari nama atau email', 'Semua Role', 'Akun Terhapus', 'Tambah Pengguna', 'Reset Password', 'Nonaktifkan', 'Hapus Akun', 'Pulihkan']) {
    assert.ok(page.includes(requiredText), `missing: ${requiredText}`);
  }
  assert.match(page, /generated_password/);
  assert.match(page, /navigator\.clipboard\.writeText/);
  assert.match(page, /oneTimePassword\.value = null/);
});

test('authenticated user management page uses only the global application layout', () => {
  const app = readFileSync(new URL('../../resources/js/App.vue', import.meta.url), 'utf8');
  const page = readFileSync(new URL('../../resources/js/pages/UsersPage.vue', import.meta.url), 'utf8');

  assert.match(app, /<AppLayout v-if="\$route\.meta\.requiresAuth">[\s\S]*<router-view \/>[\s\S]*<\/AppLayout>/);
  assert.doesNotMatch(page, /<\/?AppLayout(?:\s|>)/);
  assert.doesNotMatch(page, /import AppLayout/);
});
