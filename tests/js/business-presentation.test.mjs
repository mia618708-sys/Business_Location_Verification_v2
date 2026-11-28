import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';

import {
  businessGoogleMapsUrl,
  confidencePercent,
  confidenceText,
  hasMappedCoordinate,
  locationStatusLabel,
  validationStatusLabel,
  reasonLabel,
  verifiedAddressLocationLine,
  verifiedAddressText,
} from '../../resources/js/utils/businessPresentation.ts';

test('verified address text is status-aware and never promotes a draft candidate', () => {
  assert.equal(verifiedAddressText({ validation_status: 'DRAFT', verified_address: 'Alamat kandidat' }), 'Belum diverifikasi');
  assert.equal(verifiedAddressText({ validation_status: 'INVALID', verified_address: 'Alamat lama' }), 'Belum diverifikasi');
  assert.equal(verifiedAddressText({ validation_status: 'VALID', verified_address: 'Jalan Kimaja, Kota Palu' }), 'Jalan Kimaja, Kota Palu');
  assert.equal(verifiedAddressText({ validation_status: 'VALID', verified_address: null }), 'Belum diverifikasi');
});

test('validation status labels cover closed and ambiguous field outcomes', () => {
  assert.equal(validationStatusLabel('CLOSED_PERMANENTLY'), 'Toko Tutup Permanen');
  assert.equal(validationStatusLabel('AMBIGUOUS'), 'Ambigu');
  assert.equal(validationStatusLabel('VALID'), 'Sesuai / Valid');
});

test('verified address location line combines available street and lane values', () => {
  assert.equal(verifiedAddressLocationLine('Jl. WR. Supratman', 'Lrg. Melati'), 'JALAN: Jl. WR. Supratman, LRG: Lrg. Melati');
  assert.equal(verifiedAddressLocationLine('Jl. WR. Supratman', null), 'JALAN: Jl. WR. Supratman');
  assert.equal(verifiedAddressLocationLine(null, 'Lrg. Melati'), 'LRG: Lrg. Melati');
  assert.equal(verifiedAddressLocationLine('  ', ''), '');
});

test('business detail profile does not render a scraped candidate address card', () => {
  const component = readFileSync(new URL('../../resources/js/pages/BusinessDetailPage.vue', import.meta.url), 'utf8');

  assert.equal(component.includes('Alamat Kandidat Hasil Scraping'), false);
  assert.equal(component.includes('Alamat sumber SBR/CSV:'), false);
});

test('Google Maps button prioritizes the trusted Place URL of the selected business', () => {
  const placeUrl = 'https://www.google.com/maps/place/Cuci+Motor+Komplit+Depi/@-0.8901131,119.8617143,17z/data=!3d-0.8901185!4d119.8642892';
  const business = {
    original_name: 'Cuci Motor Komplit Depi',
    location_status: 'FOUND',
    latitude: -0.8901185,
    longitude: 119.8642892,
    location_provenance: { source_url: placeUrl },
  };

  assert.equal(businessGoogleMapsUrl(business), placeUrl);
});

test('Google Maps button rejects untrusted source URLs and falls back to name plus coordinate', () => {
  const result = businessGoogleMapsUrl({
    original_name: 'Cuci Motor Komplit Depi',
    location_status: 'FOUND',
    latitude: -0.8901185,
    longitude: 119.8642892,
    location_provenance: { source_url: 'https://www.google.com.evil.example/maps/place/fake' },
  });
  const parsedUrl = new URL(result);

  assert.equal(parsedUrl.origin, 'https://www.google.com');
  assert.equal(parsedUrl.pathname, '/maps/search/');
  assert.equal(parsedUrl.searchParams.get('api'), '1');
  assert.equal(parsedUrl.searchParams.get('query'), 'Cuci Motor Komplit Depi -0.8901185,119.8642892');
});

test('confidence helpers preserve the backend 0 to 100 scale without fallback', () => {
  assert.equal(confidencePercent(58), 58);
  assert.equal(confidencePercent('80'), 80);
  assert.equal(confidencePercent(140), 100);
  assert.equal(confidencePercent(-5), 0);
  assert.equal(confidencePercent(null), null);
  assert.equal(confidencePercent(undefined), null);
  assert.equal(confidencePercent('not-a-number'), null);
  assert.equal(confidenceText(null), 'Belum dinilai');
  assert.equal(confidenceText(58), '58%');
});

test('location presentation requires canonical found status and a complete finite pair', () => {
  assert.equal(hasMappedCoordinate({ location_status: 'FOUND', latitude: -0.89, longitude: 119.86 }), true);
  assert.equal(hasMappedCoordinate({ location_status: 'NOT_FOUND', latitude: -0.89, longitude: 119.86 }), false);
  assert.equal(hasMappedCoordinate({ location_status: 'FOUND', latitude: null, longitude: 119.86 }), false);
  assert.equal(locationStatusLabel('FOUND'), 'Ditemukan');
  assert.equal(locationStatusLabel('NOT_FOUND'), 'Tidak Ditemukan');
  assert.equal(locationStatusLabel('PENDING'), 'Menunggu Pencarian');
});

test('confidence reason labels explain known scoring signals', () => {
  assert.equal(reasonLabel('EXACT_NAME'), 'Nama kandidat sama dengan nama sumber.');
  assert.equal(reasonLabel('GENERIC_NAME_PENALTY'), 'Nilai dikurangi karena nama terlalu umum.');
  assert.equal(reasonLabel('UNKNOWN_SIGNAL'), 'Sinyal pendukung dari mesin pencocokan.');
});
