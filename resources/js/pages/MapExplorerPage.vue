<template>
  <div class="relative w-full h-[calc(100vh-100px)] rounded-2xl overflow-hidden border border-border-default elevation-md bg-surface-white flex flex-col">
    <!-- Floating Control Bar -->
    <div class="absolute top-4 left-4 right-4 z-20 flex flex-wrap items-center justify-between gap-3 pointer-events-none">
      <!-- Total Points & Filter Indicator Badge -->
      <div class="bg-surface-white/95 backdrop-blur-md border border-border-default shadow-md rounded-xl px-4 py-2 flex items-center gap-2.5 pointer-events-auto">
        <span
          v-if="!loading"
          class="w-2.5 h-2.5 rounded-full"
          :class="{
            'bg-emerald-500 animate-pulse': statusFilter === 'VALID',
            'bg-bps-blue-primary': statusFilter === 'ALL',
            'bg-amber-500': statusFilter === 'DRAFT',
            'bg-rose-500': statusFilter === 'INVALID',
            'bg-orange-500': statusFilter === 'CLOSED_PERMANENTLY',
            'bg-violet-500': statusFilter === 'AMBIGUOUS'
          }"
        ></span>
        <span v-else class="material-symbols-outlined text-xs text-bps-blue-primary animate-spin">progress_activity</span>

        <div class="font-sans text-xs flex items-center gap-1.5">
          <span class="font-black text-dark-navy">{{ filteredBusinesses.length }}</span>
          <span class="font-bold text-slate-secondary">
            {{ statusFilterLabel }}
          </span>
          <span v-if="selectedKecamatan" class="text-bps-blue-primary font-bold">
            • {{ KECAMATAN_MAP[selectedKecamatan]?.name }}
          </span>
        </div>
      </div>

      <!-- Filters Glassmorphism Bar -->
      <div class="bg-surface-white/95 backdrop-blur-md border border-border-default shadow-md rounded-xl p-1.5 flex flex-wrap items-center gap-2 pointer-events-auto">
        <!-- Status Filter (Default: VALID) -->
        <div class="flex items-center gap-1.5 bg-ice-blue px-2.5 py-1 rounded-lg border border-border-default">
          <span class="material-symbols-outlined text-sm text-slate-secondary">filter_list</span>
          <select
            v-model="statusFilter"
            @change="onStatusFilterChange"
            class="bg-transparent text-xs font-bold text-dark-navy focus:outline-none cursor-pointer pr-1"
          >
            <option value="VALID">🟢 Hanya Terverifikasi (Valid)</option>
            <option value="ALL">🌐 Semua Titik Terpetakan</option>
            <option value="DRAFT">🔵 Menunggu Verifikasi (Draft)</option>
            <option value="INVALID">🔴 Tidak Valid (Ditolak)</option>
            <option value="CLOSED_PERMANENTLY">🟠 Toko Tutup Permanen</option>
            <option value="AMBIGUOUS">🟣 Ambigu</option>
          </select>
        </div>

        <!-- Search Input -->
        <div class="relative">
          <span class="material-symbols-outlined absolute left-2.5 top-1/2 -translate-y-1/2 text-slate-secondary text-sm">search</span>
          <input
            v-model="searchQuery"
            type="text"
            placeholder="Cari nama/alamat..."
            class="pl-8 pr-3 py-1.5 bg-ice-blue border border-border-default rounded-lg text-xs text-dark-navy focus:outline-none focus:ring-1 focus:ring-primary w-40 sm:w-56"
          />
        </div>

        <!-- Kecamatan Selector -->
        <select
          v-model="selectedKecamatan"
          @change="onKecamatanChange"
          class="px-3 py-1.5 bg-ice-blue border border-border-default rounded-lg text-xs font-semibold text-slate-body focus:outline-none focus:ring-1 focus:ring-primary cursor-pointer"
        >
          <option value="">Semua Kecamatan</option>
          <option value="barat">Palu Barat</option>
          <option value="selatan">Palu Selatan</option>
          <option value="timur">Palu Timur</option>
          <option value="utara">Palu Utara</option>
          <option value="mantikulore">Mantikulore</option>
          <option value="tatanga">Tatanga</option>
          <option value="ulujadi">Ulujadi</option>
          <option value="tawaeli">Tawaeli</option>
        </select>

        <!-- Reset Button -->
        <button
          v-if="searchQuery || selectedKecamatan || statusFilter !== 'VALID'"
          @click="resetFilters"
          title="Reset ke Default (Hanya Valid)"
          class="p-1.5 text-slate-secondary hover:text-error hover:bg-error-container/30 rounded-lg transition-colors flex items-center justify-center"
        >
          <span class="material-symbols-outlined text-base">filter_alt_off</span>
        </button>
      </div>
    </div>

    <!-- Leaflet Map Container -->
    <div id="full-canvas-map" class="w-full h-full z-10"></div>

    <!-- Floating Selected Business Detail Card (Bottom Left) -->
    <div
      v-if="activeBusiness"
      class="absolute bottom-6 left-6 z-20 max-w-sm w-full bg-surface-white/95 backdrop-blur-md border border-border-default rounded-2xl p-4 shadow-xl animate-fade-in"
    >
      <div class="flex items-start justify-between gap-2 mb-2">
        <div>
          <div class="flex items-center gap-1.5">
            <span
              class="inline-block px-2 py-0.5 rounded text-[10px] font-bold uppercase"
              :class="validationStatusBadgeClass(activeBusiness.validation_status)"
            >
              {{ validationStatusLabel(activeBusiness.validation_status) }}
            </span>
            <span v-if="activeBusiness.category" class="text-[10px] font-medium text-slate-secondary">
              {{ activeBusiness.category }}
            </span>
          </div>
          <h4 class="font-headline text-headline-sm font-bold text-dark-navy mt-1 line-clamp-1">
            {{ activeBusiness.original_name }}
          </h4>
        </div>
        <button @click="activeBusiness = null" class="text-slate-secondary hover:text-dark-navy p-1">
          <span class="material-symbols-outlined text-base">close</span>
        </button>
      </div>

      <p class="font-sans text-xs text-slate-secondary mb-2 line-clamp-2">
        {{ activeBusiness.address || activeBusiness.normalized_address || 'Alamat belum tersedia' }}
      </p>

      <p v-if="activeBusiness.sls?.district_name || activeBusiness.sls?.village_name" class="font-sans text-[11px] text-bps-blue-primary font-medium mb-3">
        📍 {{ activeBusiness.sls?.village_name ? activeBusiness.sls?.village_name + ', ' : '' }}{{ activeBusiness.sls?.district_name || '' }}
      </p>

      <div class="flex items-center justify-between pt-2 border-t border-border-default text-xs">
        <span class="font-mono text-emerald-600 font-bold text-[11px]">
          {{ Number(activeBusiness.latitude)?.toFixed(5) }}, {{ Number(activeBusiness.longitude)?.toFixed(5) }}
        </span>
        <router-link
          :to="`/businesses/${activeBusiness.id}`"
          class="inline-flex items-center gap-1 text-xs font-bold text-white bg-bps-blue-primary px-3 py-1.5 rounded-lg hover:bg-bps-blue-hover transition-colors"
        >
          <span>Detail Lengkap</span>
          <span class="material-symbols-outlined text-sm">arrow_forward</span>
        </router-link>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted, onUnmounted, watch, nextTick } from 'vue';
import http from '../api/http';
import L from 'leaflet';
import { hasMappedCoordinate, validationStatusLabel } from '../utils/businessPresentation';

const businesses = ref<any[]>([]);
const loading = ref(false);
const searchQuery = ref('');
const selectedKecamatan = ref('');
const statusFilter = ref('VALID'); // Default to VALID as requested
const activeBusiness = ref<any>(null);

let mapInstance: L.Map | null = null;
let markersLayer: L.LayerGroup | null = null;

const statusFilterLabel = computed(() => {
  switch (statusFilter.value) {
    case 'VALID': return 'Titik Terverifikasi (Valid)';
    case 'ALL': return 'Titik Terpetakan (Semua)';
    case 'DRAFT': return 'Titik Menunggu Verifikasi';
    case 'INVALID': return 'Titik Tidak Valid';
    case 'CLOSED_PERMANENTLY': return 'Usaha Tutup Permanen';
    case 'AMBIGUOUS': return 'Titik Ambigu';
    default: return 'Titik Terpetakan';
  }
});

function validationStatusBadgeClass(status: string | null | undefined): string {
  if (status === 'VALID') return 'bg-emerald-100 text-emerald-700 border border-emerald-300';
  if (status === 'INVALID') return 'bg-rose-100 text-rose-700 border border-rose-300';
  if (status === 'CLOSED_PERMANENTLY') return 'bg-orange-100 text-orange-700 border border-orange-300';
  if (status === 'AMBIGUOUS') return 'bg-violet-100 text-violet-700 border border-violet-300';

  return 'bg-blue-100 text-blue-700 border border-blue-300';
}

const KECAMATAN_MAP: Record<string, { name: string; code: string; center: [number, number]; zoom: number; keywords: string[] }> = {
  'barat': {
    name: 'Palu Barat',
    code: '7271010',
    center: [-0.8931, 119.8550],
    zoom: 14,
    keywords: ['barat', 'kamonji', 'bayaoge', 'sirani', 'sirnan', 'lere', 'donggala kodi', 'balaroa', 'ujo']
  },
  'selatan': {
    name: 'Palu Selatan',
    code: '7271020',
    center: [-0.9250, 119.8880],
    zoom: 14,
    keywords: ['selatan', 'birobuli', 'tatura', 'petobo', 'palupi', 'pengawu']
  },
  'timur': {
    name: 'Palu Timur',
    code: '7271030',
    center: [-0.8870, 119.8820],
    zoom: 14,
    keywords: ['timur', 'besusu', 'lolu', 'tanamodindi']
  },
  'utara': {
    name: 'Palu Utara',
    code: '7271040',
    center: [-0.7850, 119.8700],
    zoom: 13,
    keywords: ['utara', 'kayumalue', 'mamboro', 'taipa']
  },
  'mantikulore': {
    name: 'Mantikulore',
    code: '7271050',
    center: [-0.8750, 119.9100],
    zoom: 13,
    keywords: ['mantikulore', 'tondo', 'talise', 'lasoani', 'poboya', 'kawatuna', 'layana']
  },
  'tatanga': {
    name: 'Tatanga',
    code: '7271060',
    center: [-0.9180, 119.8620],
    zoom: 14,
    keywords: ['tatanga', 'palupi', 'pengawu', 'boyaoge', 'duyu', 'tawanjuka']
  },
  'ulujadi': {
    name: 'Ulujadi',
    code: '7271070',
    center: [-0.8720, 119.8320],
    zoom: 14,
    keywords: ['ulujadi', 'kabonena', 'donggala kodi', 'silae', 'tipo', 'buluri']
  },
  'tawaeli': {
    name: 'Tawaeli',
    code: '7271080',
    center: [-0.7250, 119.8850],
    zoom: 13,
    keywords: ['tawaeli', 'pantoloan', 'baiya', 'lambara', 'panau']
  }
};

function matchesKecamatan(biz: any, kecKey: string): boolean {
  if (!kecKey) return true;
  const kec = KECAMATAN_MAP[kecKey];
  if (!kec) return true;

  // 1. SLS District Name
  const slsDist = (biz.sls?.district_name || '').toLowerCase();
  if (slsDist.includes(kec.name.toLowerCase()) || slsDist.includes(kecKey)) {
    return true;
  }

  // 2. SLS Code prefix
  const slsCode = String(biz.sls_code || biz.sls?.code || '');
  if (slsCode.startsWith(kec.code) || slsCode.startsWith(kec.code.substring(4))) {
    return true;
  }

  // 3. District Code
  const distCode = String(biz.district_code || '').toLowerCase();
  if (distCode === kec.code || distCode.includes(kecKey) || distCode.includes(kec.name.toLowerCase())) {
    return true;
  }

  // 4. Address fields & Village Name
  const fullAddress = `${biz.address || ''} ${biz.normalized_address || ''} ${biz.original_name || ''} ${biz.sls?.village_name || ''}`.toLowerCase();
  if (fullAddress.includes(kec.name.toLowerCase()) || fullAddress.includes(kecKey)) {
    return true;
  }

  // 5. Keyword mapping
  return kec.keywords.some(kw => fullAddress.includes(kw));
}

function matchesSearch(biz: any, query: string): boolean {
  if (!query) return true;
  const q = query.toLowerCase().trim();
  const searchCorpus = `${biz.original_name || ''} ${biz.normalized_name || ''} ${biz.address || ''} ${biz.sls_code || ''} ${biz.sls?.village_name || ''} ${biz.sls?.district_name || ''}`.toLowerCase();
  return searchCorpus.includes(q);
}

const filteredBusinesses = computed(() => {
  return businesses.value.filter(b => {
    if (!hasMappedCoordinate(b)) return false;

    if (!matchesSearch(b, searchQuery.value)) return false;
    if (!matchesKecamatan(b, selectedKecamatan.value)) return false;

    return true;
  });
});

function initMap() {
  const container = document.getElementById('full-canvas-map');
  if (!container || mapInstance) return;

  // Center on Kota Palu coordinates
  mapInstance = L.map(container).setView([-0.8917, 119.8707], 13);

  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '&copy; OpenStreetMap contributors',
    maxZoom: 19,
  }).addTo(mapInstance);

  markersLayer = L.layerGroup().addTo(mapInstance);
  renderMarkers();

  setTimeout(() => {
    mapInstance?.invalidateSize();
  }, 200);
}

function renderMarkers() {
  if (!mapInstance || !markersLayer) return;

  markersLayer.clearLayers();

  const bounds: [number, number][] = [];

  // Create lightweight styled div icons per status
  const getIconForBusiness = (biz: any) => {
    const markerStyles: Record<string, { gradient: string; shadow: string; icon: string }> = {
      VALID: { gradient: 'linear-gradient(135deg, #10B981, #059669)', shadow: 'rgba(16, 185, 129, 0.45)', icon: 'verified' },
      INVALID: { gradient: 'linear-gradient(135deg, #EF4444, #DC2626)', shadow: 'rgba(239, 68, 68, 0.45)', icon: 'cancel' },
      CLOSED_PERMANENTLY: { gradient: 'linear-gradient(135deg, #F97316, #EA580C)', shadow: 'rgba(249, 115, 22, 0.45)', icon: 'domain_disabled' },
      AMBIGUOUS: { gradient: 'linear-gradient(135deg, #8B5CF6, #7C3AED)', shadow: 'rgba(139, 92, 246, 0.45)', icon: 'help' },
      DRAFT: { gradient: 'linear-gradient(135deg, #0093DD, #007EBE)', shadow: 'rgba(0, 147, 221, 0.4)', icon: 'storefront' },
    };
    const markerStyle = markerStyles[biz.validation_status] || markerStyles.DRAFT;

    return L.divIcon({
      className: 'custom-map-pin',
      html: `
        <div style="background: ${markerStyle.gradient}; width: 28px; height: 28px; border-radius: 50%; border: 2px solid white; box-shadow: 0 2px 6px ${markerStyle.shadow}; display: flex; align-items: center; justify-content: center; color: white; cursor: pointer; transition: transform 0.2s;">
          <span class="material-symbols-outlined" style="font-size: 15px;">${markerStyle.icon}</span>
        </div>
      `,
      iconSize: [28, 28],
      iconAnchor: [14, 14],
    });
  };

  filteredBusinesses.value.forEach(biz => {
    const lat = Number(biz.latitude);
    const lng = Number(biz.longitude);
    bounds.push([lat, lng]);

    const marker = L.marker([lat, lng], { icon: getIconForBusiness(biz) });
    marker.on('click', () => {
      activeBusiness.value = biz;
    });

    const addr = biz.address || biz.normalized_address || 'Alamat belum tersedia';
    const statusLabel = validationStatusLabel(biz.validation_status);
    const statusColors: Record<string, string> = {
      VALID: '#10B981',
      INVALID: '#EF4444',
      CLOSED_PERMANENTLY: '#F97316',
      AMBIGUOUS: '#8B5CF6',
      DRAFT: '#0093DD',
    };
    const statusColor = statusColors[biz.validation_status] || statusColors.DRAFT;

    marker.bindPopup(`
      <div style="font-family: 'Plus Jakarta Sans', sans-serif; font-size: 12px; padding: 2px; min-width: 170px;">
        <span style="font-size: 10px; font-weight: bold; color: ${statusColor};">${statusLabel}</span><br>
        <strong style="color: #0F172A; font-size: 13px;">${biz.original_name}</strong><br>
        <span style="color: #64748B; font-size: 11px; display: block; margin: 3px 0;">${addr}</span>
        <span style="font-family: monospace; font-size: 10.5px; color: #10B981; font-weight: bold;">${lat.toFixed(5)}, ${lng.toFixed(5)}</span>
      </div>
    `);
    markersLayer?.addLayer(marker);
  });

  // Fit bounds if search or kecamatan is active and points exist
  if (bounds.length > 0 && (selectedKecamatan.value || searchQuery.value)) {
    try {
      mapInstance.fitBounds(bounds, { padding: [50, 50], maxZoom: 15 });
    } catch (e) {}
  }
}

function onKecamatanChange() {
  if (selectedKecamatan.value && KECAMATAN_MAP[selectedKecamatan.value]) {
    const target = KECAMATAN_MAP[selectedKecamatan.value];
    if (mapInstance) {
      mapInstance.flyTo(target.center, target.zoom, { duration: 1.2 });
    }
  } else if (!selectedKecamatan.value && mapInstance) {
    mapInstance.flyTo([-0.8917, 119.8707], 13, { duration: 1.0 });
  }
  renderMarkers();
}

function onStatusFilterChange() {
  loadAllBusinesses();
}

function resetFilters() {
  searchQuery.value = '';
  selectedKecamatan.value = '';
  statusFilter.value = 'VALID';
  loadAllBusinesses();
  if (mapInstance) {
    mapInstance.flyTo([-0.8917, 119.8707], 13, { duration: 1.0 });
  }
}

watch([filteredBusinesses], () => {
  renderMarkers();
});

async function loadAllBusinesses() {
  loading.value = true;
  try {
    const params: Record<string, any> = { for_map: true };
    if (statusFilter.value !== 'ALL') {
      params.validation_status = statusFilter.value;
    }

    const res = await http.get('/businesses', { params });
    if (res.data?.data) {
      businesses.value = res.data.data;
      renderMarkers();
    }
  } catch (err) {
    console.error('Error loading map businesses:', err);
  } finally {
    loading.value = false;
  }
}

onMounted(() => {
  nextTick(() => {
    initMap();
    loadAllBusinesses();
  });
});

onUnmounted(() => {
  if (mapInstance) {
    mapInstance.remove();
    mapInstance = null;
  }
});
</script>
