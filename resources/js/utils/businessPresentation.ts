export type LocationStatus = 'PENDING' | 'FOUND' | 'NOT_FOUND';
export type ValidationStatus = 'DRAFT' | 'VALID' | 'INVALID' | 'CLOSED_PERMANENTLY' | 'AMBIGUOUS';

interface CoordinateBearingBusiness {
  location_status?: string | null;
  latitude?: unknown;
  longitude?: unknown;
}

interface GoogleMapsBusiness extends CoordinateBearingBusiness {
  original_name?: string | null;
  maps_url?: string | null;
  location_provenance?: {
    source_url?: string | null;
  } | null;
}

interface VerifiedAddressBusiness {
  validation_status?: string | null;
  verified_address?: string | null;
}

const trustedGoogleMapsHosts = new Set([
  'google.com',
  'www.google.com',
  'maps.google.com',
  'google.co.id',
  'www.google.co.id',
  'maps.google.co.id',
]);

export function confidencePercent(value: unknown): number | null {
  if (value === null || value === undefined || value === '') {
    return null;
  }

  const numericValue = Number(value);
  if (!Number.isFinite(numericValue)) {
    return null;
  }

  return Math.min(100, Math.max(0, Math.round(numericValue)));
}

export function confidenceText(value: unknown): string {
  const percentage = confidencePercent(value);

  return percentage === null ? 'Belum dinilai' : `${percentage}%`;
}

export function hasMappedCoordinate(business: CoordinateBearingBusiness | null | undefined): boolean {
  if (!business || business.location_status !== 'FOUND') {
    return false;
  }

  const latitude = Number(business.latitude);
  const longitude = Number(business.longitude);

  return Number.isFinite(latitude)
    && Number.isFinite(longitude)
    && business.latitude !== null
    && business.longitude !== null
    && latitude >= -90
    && latitude <= 90
    && longitude >= -180
    && longitude <= 180
    && !(latitude === 0 && longitude === 0);
}

export function businessGoogleMapsUrl(business: GoogleMapsBusiness | null | undefined): string {
  if (!hasMappedCoordinate(business)) {
    return '';
  }

  const sourceUrls = [
    business?.location_provenance?.source_url,
    business?.maps_url,
  ];

  for (const sourceUrl of sourceUrls) {
    if (isTrustedGoogleMapsPlaceUrl(sourceUrl)) {
      return sourceUrl!.trim();
    }
  }

  const latitude = Number(business?.latitude);
  const longitude = Number(business?.longitude);
  const businessName = business?.original_name?.trim() || 'Lokasi usaha';
  const query = encodeURIComponent(`${businessName} ${latitude},${longitude}`);

  return `https://www.google.com/maps/search/?api=1&query=${query}`;
}

function isTrustedGoogleMapsPlaceUrl(value: string | null | undefined): boolean {
  if (!value) {
    return false;
  }

  try {
    const url = new URL(value.trim());
    const host = url.hostname.toLowerCase();

    if (url.protocol !== 'https:') {
      return false;
    }

    if (host === 'maps.app.goo.gl') {
      return url.pathname.length > 1;
    }

    return trustedGoogleMapsHosts.has(host) && url.pathname.startsWith('/maps/place/');
  } catch {
    return false;
  }
}

export function locationStatusLabel(status: string | null | undefined): string {
  if (status === 'FOUND') return 'Ditemukan';
  if (status === 'NOT_FOUND') return 'Tidak Ditemukan';

  return 'Menunggu Pencarian';
}

export function validationStatusLabel(status: string | null | undefined): string {
  if (status === 'VALID') return 'Sesuai / Valid';
  if (status === 'INVALID') return 'Tidak Valid';
  if (status === 'CLOSED_PERMANENTLY') return 'Toko Tutup Permanen';
  if (status === 'AMBIGUOUS') return 'Ambigu';

  return 'Draft';
}

export function verifiedAddressText(business: VerifiedAddressBusiness | null | undefined): string {
  if (business?.validation_status !== 'VALID') {
    return 'Belum diverifikasi';
  }

  const address = business.verified_address?.trim();

  return address || 'Belum diverifikasi';
}

export function verifiedAddressLocationLine(
  street: string | null | undefined,
  lane: string | null | undefined,
): string {
  const parts = [];
  const normalizedStreet = street?.trim();
  const normalizedLane = lane?.trim();

  if (normalizedStreet) {
    parts.push(`JALAN: ${normalizedStreet}`);
  }

  if (normalizedLane) {
    parts.push(`LRG: ${normalizedLane}`);
  }

  return parts.join(', ');
}

export function reasonLabel(code: string): string {
  const labels: Record<string, string> = {
    EXACT_NAME: 'Nama kandidat sama dengan nama sumber.',
    HIGH_NAME_SIMILARITY: 'Nama kandidat sangat mirip dengan nama sumber.',
    SAME_VILLAGE: 'Alamat kandidat berada di kelurahan yang sama.',
    SAME_DISTRICT: 'Alamat kandidat berada di kecamatan yang sama.',
    SAME_CITY: 'Alamat kandidat berada di Kota Palu.',
    NEAR_SLS_REFERENCE: 'Titik kandidat dekat dengan referensi wilayah SLS.',
    OUTSIDE_SLS: 'Titik kandidat berada jauh dari referensi wilayah SLS.',
    CATEGORY_MATCH: 'Kategori tempat tersedia sebagai bukti pendukung.',
    GENERIC_NAME_PENALTY: 'Nilai dikurangi karena nama terlalu umum.',
  };

  return labels[code] ?? 'Sinyal pendukung dari mesin pencocokan.';
}
