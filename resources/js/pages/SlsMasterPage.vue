<template>
  <div class="space-y-6">
    <!-- Header Section -->
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-end gap-4">
      <div>
        <h1 class="font-headline text-headline-lg font-extrabold text-dark-navy tracking-tight">Master SLS &amp; Wilayah</h1>
        <p class="font-sans text-body-regular text-slate-secondary mt-0.5">
          Referensi Kode Wilayah dan Satuan Lingkungan Setempat BPS Kota Palu (16-Digit Standar Nasional).
        </p>
      </div>
      <button
        @click="downloadMasterReference"
        class="inline-flex items-center gap-2 bg-surface-white border border-border-default text-dark-navy px-4 py-2 rounded-xl hover:bg-ice-blue transition-colors elevation-sm font-sans text-xs font-bold"
      >
        <span class="material-symbols-outlined text-base text-bps-blue-primary">download</span>
        <span>Unduh Referensi Master SLS</span>
      </button>
    </div>

    <!-- 16-Digit SLS Deconstruction Bento Banner -->
    <section class="bg-surface-white rounded-2xl border border-border-default elevation-sm p-6">
      <div class="flex items-center gap-2 mb-4">
        <span class="material-symbols-outlined text-bps-blue-primary text-xl">account_tree</span>
        <h2 class="font-headline text-headline-md font-bold text-dark-navy">Struktur Kode Wilayah SLS BPS (16 Digit)</h2>
      </div>

      <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-3.5">
        <!-- PP -->
        <div class="bg-ice-blue p-4 rounded-xl border border-border-default flex flex-col justify-between">
          <span class="font-sans text-[10px] text-slate-secondary uppercase tracking-wider font-bold">Provinsi (PP)</span>
          <div>
            <span class="font-mono text-xl font-extrabold text-bps-blue-primary block mt-1">{{ provinceCode }}</span>
            <span class="font-sans text-xs font-semibold text-dark-navy mt-0.5 block">{{ provinceName }}</span>
          </div>
        </div>

        <!-- KK -->
        <div class="bg-ice-blue p-4 rounded-xl border border-border-default flex flex-col justify-between">
          <span class="font-sans text-[10px] text-slate-secondary uppercase tracking-wider font-bold">Kab/Kota (KK)</span>
          <div>
            <span class="font-mono text-xl font-extrabold text-bps-blue-primary block mt-1">{{ cityCode }}</span>
            <span class="font-sans text-xs font-semibold text-dark-navy mt-0.5 block">{{ cityName }}</span>
          </div>
        </div>

        <!-- KKK -->
        <div class="bg-soft-blue p-4 rounded-xl border border-primary-fixed-dim/50 flex flex-col justify-between">
          <span class="font-sans text-[10px] text-bps-blue-primary uppercase tracking-wider font-bold">Kecamatan (KKK)</span>
          <div>
            <span class="font-mono text-xl font-extrabold text-primary-container block mt-1">{{ districtCodesLabel }}</span>
            <span class="font-sans text-xs font-semibold text-dark-navy mt-0.5 block">{{ districtCount }} Kecamatan</span>
          </div>
        </div>

        <!-- DDD -->
        <div class="bg-soft-blue p-4 rounded-xl border border-primary-fixed-dim/50 flex flex-col justify-between">
          <span class="font-sans text-[10px] text-bps-blue-primary uppercase tracking-wider font-bold">Kelurahan (DDD)</span>
          <div>
            <span class="font-mono text-xl font-extrabold text-primary-container block mt-1">{{ villageCodesLabel }}</span>
            <span class="font-sans text-xs font-semibold text-dark-navy mt-0.5 block">{{ villageCount }} Kelurahan</span>
          </div>
        </div>

        <!-- SSSS -->
        <div class="bg-soft-green p-4 rounded-xl border border-pastel-green/60 flex flex-col justify-between">
          <span class="font-sans text-[10px] text-bps-green-success uppercase tracking-wider font-bold">Kode SLS (SSSS)</span>
          <div>
            <span class="font-mono text-xl font-extrabold text-bps-green-success block mt-1">0001..</span>
            <span class="font-sans text-xs font-semibold text-dark-navy mt-0.5 block">Satuan Lingkungan</span>
          </div>
        </div>

        <!-- SS -->
        <div class="bg-soft-green p-4 rounded-xl border border-pastel-green/60 flex flex-col justify-between">
          <span class="font-sans text-[10px] text-bps-green-success uppercase tracking-wider font-bold">SubSLS (SS)</span>
          <div>
            <span class="font-mono text-xl font-extrabold text-bps-green-success block mt-1">01..</span>
            <span class="font-sans text-xs font-semibold text-dark-navy mt-0.5 block">Sub Satuan</span>
          </div>
        </div>
      </div>
    </section>

    <!-- Region Reference Table -->
    <section class="bg-surface-white rounded-2xl border border-border-default elevation-sm overflow-hidden flex flex-col">
      <div class="p-4 border-b border-border-default bg-surface-white flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3">
        <h3 class="font-headline text-headline-sm font-bold text-dark-navy flex items-center gap-2">
          <span class="material-symbols-outlined text-bps-blue-primary text-lg">location_city</span>
          <span>Daftar {{ villageCount }} Kelurahan &amp; {{ districtCount }} Kecamatan</span>
        </h3>
        <div class="relative w-full sm:w-72">
          <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-slate-secondary text-sm">search</span>
          <input
            v-model="searchQuery"
            type="text"
            placeholder="Cari kelurahan, kecamatan, kode..."
            class="w-full pl-9 pr-4 py-1.5 bg-ice-blue border border-border-default rounded-xl text-xs text-dark-navy focus:outline-none focus:ring-1 focus:ring-primary"
          />
        </div>
      </div>

      <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
          <thead>
            <tr class="bg-ice-blue border-b border-border-default">
              <th class="py-3 px-4 font-sans text-label-meta text-slate-secondary uppercase tracking-wider w-12 text-center">No</th>
              <th class="py-3 px-4 font-sans text-label-meta text-slate-secondary uppercase tracking-wider">Kecamatan</th>
              <th class="py-3 px-4 font-sans text-label-meta text-slate-secondary uppercase tracking-wider">Nama Kelurahan</th>
              <th class="py-3 px-4 font-sans text-label-meta text-slate-secondary uppercase tracking-wider">Kode Prefix (10-Digit)</th>
              <th class="py-3 px-4 font-sans text-label-meta text-slate-secondary uppercase tracking-wider">Centroid (Lat, Long)</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-border-default font-sans text-xs">
            <tr
              v-for="(item, idx) in filteredSlsList"
              :key="item.code"
              class="hover:bg-ice-blue/50 transition-colors"
            >
              <td class="py-2.5 px-4 text-center font-mono text-slate-secondary">{{ idx + 1 }}</td>
              <td class="py-2.5 px-4 font-semibold text-dark-navy">{{ item.district_name || '—' }}</td>
              <td class="py-2.5 px-4 text-slate-body font-medium">{{ item.village_name || '—' }}</td>
              <td class="py-2.5 px-4 font-mono font-bold text-bps-blue-primary">
                <span class="bg-soft-blue px-2 py-0.5 rounded-lg border border-primary-fixed-dim/40">
                  {{ item.code }}
                </span>
              </td>
              <td class="py-2.5 px-4 font-mono text-slate-secondary">
                <span v-if="item.latitude !== null && item.longitude !== null">
                  {{ item.latitude.toFixed(4) }}, {{ item.longitude.toFixed(4) }}
                </span>
                <span v-else class="italic">Centroid tidak tersedia</span>
              </td>
            </tr>
            <tr v-if="isLoading">
              <td colspan="5" class="py-8 text-center text-slate-secondary">Memuat data master SLS…</td>
            </tr>
            <tr v-else-if="loadError">
              <td colspan="5" class="py-8 text-center text-bps-red-error">{{ loadError }}</td>
            </tr>
            <tr v-else-if="filteredSlsList.length === 0">
              <td colspan="5" class="py-8 text-center text-slate-secondary">Tidak ada data master SLS yang cocok.</td>
            </tr>
          </tbody>
        </table>
      </div>
    </section>
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import http from '../api/http';

interface SlsRecord {
  code: string;
  province_code: string | null;
  province_name: string | null;
  city_code: string | null;
  city_name: string | null;
  district_code: string | null;
  district_name: string | null;
  village_code: string | null;
  village_name: string | null;
  latitude: number | null;
  longitude: number | null;
}

const searchQuery = ref('');
const slsMasterData = ref<SlsRecord[]>([]);
const isLoading = ref(true);
const loadError = ref('');

const firstSls = computed(() => slsMasterData.value[0] ?? null);
const provinceCode = computed(() => firstSls.value?.province_code || '—');
const provinceName = computed(() => firstSls.value?.province_name || 'Belum tersedia');
const cityCode = computed(() => firstSls.value?.city_code || '—');
const cityName = computed(() => firstSls.value?.city_name || 'Belum tersedia');
const districtCodes = computed(() => uniqueValues('district_code'));
const villageCodes = computed(() => uniqueValues('village_code'));
const districtCount = computed(() => uniqueValues('district_name').length);
const villageCount = computed(() => uniqueValues('village_name').length);
const districtCodesLabel = computed(() => rangeLabel(districtCodes.value));
const villageCodesLabel = computed(() => rangeLabel(villageCodes.value));

const filteredSlsList = computed(() => {
  const query = searchQuery.value.trim().toLowerCase();
  if (!query) {
    return slsMasterData.value;
  }

  return slsMasterData.value.filter((item) => (
    item.district_name?.toLowerCase().includes(query)
    || item.village_name?.toLowerCase().includes(query)
    || item.code.toLowerCase().includes(query)
  ));
});

function uniqueValues(field: keyof SlsRecord): string[] {
  return [...new Set(
    slsMasterData.value
      .map((item) => item[field])
      .filter((value): value is string => typeof value === 'string' && value.length > 0),
  )].sort();
}

function rangeLabel(values: string[]): string {
  if (values.length === 0) {
    return '—';
  }

  return values.length === 1 ? values[0] : `${values[0]}–${values[values.length - 1]}`;
}

async function loadSlsMaster(): Promise<void> {
  isLoading.value = true;
  loadError.value = '';

  try {
    const response = await http.get('/sls', { params: { all: true } });
    slsMasterData.value = response.data.data;
  } catch {
    loadError.value = 'Data master SLS gagal dimuat dari database.';
  } finally {
    isLoading.value = false;
  }
}

function csvCell(value: unknown): string {
  const text = value === null || value === undefined ? '' : String(value);
  return `"${text.replaceAll('"', '""')}"`;
}

function downloadMasterReference(): void {
  const rows = slsMasterData.value.map((item) => [
    item.district_name,
    item.village_name,
    item.code,
    item.latitude,
    item.longitude,
  ].map(csvCell).join(','));
  const csvContent = [
    'kecamatan,kelurahan,kode_sls,latitude_centroid,longitude_centroid',
    ...rows,
  ].join('\n');
  const blobUrl = URL.createObjectURL(new Blob([csvContent], { type: 'text/csv;charset=utf-8' }));
  const link = document.createElement('a');
  link.href = blobUrl;
  link.download = 'master_sls_bps_kota_palu.csv';
  link.click();
  URL.revokeObjectURL(blobUrl);
}

onMounted(loadSlsMaster);
</script>
