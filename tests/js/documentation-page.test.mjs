import assert from 'node:assert/strict';
import { existsSync, readFileSync } from 'node:fs';
import test from 'node:test';

const projectFile = (relativePath) => new URL(`../../${relativePath}`, import.meta.url);

test('documentation route is authenticated and appears after Audit Logs in the sidebar', () => {
  const router = readFileSync(projectFile('resources/js/router/index.ts'), 'utf8');
  const layout = readFileSync(projectFile('resources/js/layouts/AppLayout.vue'), 'utf8');

  assert.match(router, /path:\s*'\/documentation'[\s\S]*name:\s*'documentation'[\s\S]*requiresAuth:\s*true/);
  assert.match(layout, /label:\s*'Audit Logs'[\s\S]*label:\s*'Dokumentasi'/);
  assert.match(layout, /case\s+'documentation':\s*return\s+'Dokumentasi Sistem & Panduan Operasional'/);
});

test('documentation page covers scraping, verification, decisions, and troubleshooting', () => {
  const pagePath = projectFile('resources/js/pages/DocumentationPage.vue');

  assert.equal(existsSync(pagePath), true);

  const page = readFileSync(pagePath, 'utf8');

  assert.match(page, /Gambaran Alur Sistem/);
  assert.match(page, /Instalasi Chrome Extension/);
  assert.match(page, /Tutorial Menjalankan Scraping/);
  assert.match(page, /Cara Kerja dan Integritas Data/);
  assert.match(page, /Tutorial Verifikasi Lapangan/);
  assert.match(page, /Panduan Keputusan Status/);
  assert.match(page, /Troubleshooting/);
  assert.match(page, /downloadAuthenticatedExtension/);
  assert.match(page, /<article/);
  assert.match(page, /<nav[^>]+aria-label="Daftar isi dokumentasi"/);
});

test('every documented section links its accessible label to the rendered heading', () => {
  const page = readFileSync(projectFile('resources/js/pages/DocumentationPage.vue'), 'utf8');
  const labelledByIds = [...page.matchAll(/<section[^>]+aria-labelledby="([^"]+)"/g)].map((match) => match[1]);

  assert.equal(labelledByIds.length, 7);

  for (const labelledById of labelledByIds) {
    assert.equal(page.includes(`heading-id="${labelledById}"`), true);
  }
});

test('documentation explains the extension pairing workflow before scraping', () => {
  const page = readFileSync(projectFile('resources/js/pages/DocumentationPage.vue'), 'utf8');

  assert.match(page, /Hubungkan Extension dengan Kode Pairing/);
  assert.match(page, /pairingSteps/);
  assert.match(page, /ikon puzzle/);
  assert.match(page, /Kode Pairing/);
  assert.match(page, /Terhubung sebagai/);
  assert.match(page, /berlaku 5 menit/);
  assert.match(page, /status[\s\S]{0,80}READY/);
  assert.match(page, /hanya menyimpan URL server/);
});
