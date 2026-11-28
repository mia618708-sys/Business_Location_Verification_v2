<template>
  <div class="space-y-6">
    <!-- Header Action Bar -->
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-end gap-4">
      <div>
        <h2 class="font-headline text-headline-lg font-extrabold text-dark-navy tracking-tight">Daftar Data Usaha</h2>
        <p class="font-sans text-body-regular text-slate-secondary mt-0.5">Kelola dan verifikasi data spasial usaha Kota Palu secara batch atau individual.</p>
      </div>
      <div>
        <router-link
          to="/map-explorer"
          class="inline-flex items-center gap-2 px-4 py-2 bg-surface-white border border-border-default rounded-xl text-bps-blue-primary font-sans text-body-semibold hover:bg-ice-blue transition-colors elevation-sm"
        >
          <span class="material-symbols-outlined text-lg">map</span>
          <span>Buka Peta Spasial</span>
        </router-link>
      </div>
    </div>

    <!-- Smart Filter & Search Canvas -->
    <div class="bg-surface-white border border-border-default rounded-2xl p-4 elevation-sm">
      <div class="flex flex-wrap items-center gap-2.5">
        <!-- Search Input -->
        <div class="relative flex-1 min-w-[240px]">
          <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-secondary text-lg">search</span>
          <input
            v-model="searchQuery"
            @input="handleSearch"
            type="text"
            placeholder="Cari nama usaha, SLS 16-digit, NIB..."
            class="w-full pl-10 pr-4 py-2.5 bg-main-background border border-border-default rounded-xl text-xs sm:text-sm font-medium text-dark-navy placeholder:text-slate-secondary focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all"
          />
        </div>

        <!-- Custom Dropdowns (Strict fixed-width containers so buttons NEVER change width or jump) -->
        <CustomSelect
          v-model="locationStatusFilter"
          :options="locationStatusOptions"
          @change="fetchBusinesses(1)"
          custom-class="w-[145px] min-w-[145px] shrink-0"
        />

        <CustomSelect
          v-model="attemptsFilter"
          :options="attemptsOptions"
          @change="fetchBusinesses(1)"
          custom-class="w-[165px] min-w-[165px] shrink-0"
        />

        <CustomSelect
          v-model="confidenceRangeFilter"
          :options="confidenceRangeOptions"
          @change="fetchBusinesses(1)"
          custom-class="w-[145px] min-w-[145px] shrink-0"
        />

        <CustomSelect
          v-model="validationStatusFilter"
          :options="validationStatusOptions"
          @change="fetchBusinesses(1)"
          custom-class="w-[185px] min-w-[185px] shrink-0"
        />

        <CustomSelect
          v-model="perPage"
          :options="perPageOptions"
          @change="fetchBusinesses(1)"
          custom-class="w-[110px] min-w-[110px] shrink-0"
        />

        <!-- Reset Button (Reserved constant slot so filters NEVER shift position) -->
        <button
          type="button"
          @click="hasActiveFilters && resetFilters()"
          :disabled="!hasActiveFilters"
          :class="[
            hasActiveFilters
              ? 'opacity-100 visible text-error bg-error-container/40 hover:bg-error-container border-error-container cursor-pointer'
              : 'opacity-0 invisible pointer-events-none border-transparent'
          ]"
          class="p-2.5 border rounded-xl transition-all duration-150 shrink-0 flex items-center justify-center w-[42px] h-[42px]"
          title="Reset Semua Filter"
        >
          <span class="material-symbols-outlined text-lg block">filter_alt_off</span>
        </button>
      </div>

      <!-- Bulk Action Bar -->
      <div v-if="selectedIds.length > 0" class="mt-3 pt-3 border-t border-border-default flex items-center justify-between bg-soft-blue/40 px-3 py-2 rounded-xl">
        <div class="flex items-center gap-2 text-xs font-semibold text-bps-blue-primary">
          <span class="material-symbols-outlined text-base">check_circle</span>
          <span>{{ selectedIds.length }} usaha dipilih</span>
        </div>
        <div class="flex items-center gap-2">
          <button
            @click="clearSelection"
            class="px-2.5 py-1 text-xs text-slate-secondary hover:text-dark-navy transition-colors font-semibold"
          >
            Batal
          </button>
          <button
            @click="handleBulkDelete"
            :disabled="bulkDeleting"
            class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-error text-white rounded-lg text-xs font-bold hover:bg-error/90 transition-colors shadow-xs"
          >
            <span class="material-symbols-outlined text-sm">delete</span>
            <span>{{ bulkDeleting ? 'Menghapus...' : 'Hapus Terpilih' }}</span>
          </button>
        </div>
      </div>
    </div>

    <!-- Data Table Container -->
    <div class="bg-surface-white border border-border-default rounded-2xl overflow-hidden elevation-sm">
      <div v-if="loading" class="p-12 text-center">
        <span class="material-symbols-outlined text-4xl text-bps-blue-primary animate-spin">progress_activity</span>
        <p class="mt-2 text-body-semibold text-slate-secondary">Memuat data usaha...</p>
      </div>

      <div v-else-if="businesses.length === 0" class="p-12 text-center">
        <span class="material-symbols-outlined text-4xl text-slate-secondary">search_off</span>
        <p class="mt-2 text-headline-sm font-bold text-dark-navy">Tidak ada data usaha ditemukan</p>
        <p class="text-body-regular text-slate-secondary mt-1">Coba sesuaikan kata kunci pencarian atau filter yang diterapkan.</p>
        <button
          v-if="hasActiveFilters"
          @click="resetFilters"
          class="mt-4 px-4 py-2 bg-ice-blue border border-border-default text-bps-blue-primary rounded-xl text-xs font-bold hover:bg-soft-blue transition-colors"
        >
          Reset Filter Pencarian
        </button>
      </div>

      <div v-else class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
          <thead>
            <tr class="bg-ice-blue border-b border-border-default">
              <th class="py-3 px-4 w-10 text-center">
                <input
                  type="checkbox"
                  :checked="isAllSelected"
                  @change="toggleSelectAll"
                  class="rounded border-border-default text-primary focus:ring-primary/20"
                />
              </th>
              <th class="py-3 px-4 font-sans text-label-meta text-slate-secondary uppercase tracking-wider">ID &amp; Nama Usaha</th>
              <th class="py-3 px-4 font-sans text-label-meta text-slate-secondary uppercase tracking-wider">SLS &amp; Wilayah</th>
              <th class="py-3 px-4 font-sans text-label-meta text-slate-secondary uppercase tracking-wider">Koordinat</th>
              <th class="py-3 px-4 font-sans text-label-meta text-slate-secondary uppercase tracking-wider">Status Lokasi</th>
              <th class="py-3 px-4 font-sans text-label-meta text-slate-secondary uppercase tracking-wider">Validasi</th>
              <th class="py-3 px-4 font-sans text-label-meta text-slate-secondary uppercase tracking-wider">Akurasi</th>
              <th class="py-3 px-4 font-sans text-label-meta text-slate-secondary uppercase tracking-wider text-right">Aksi</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-border-default">
            <tr
              v-for="biz in businesses"
              :key="biz.id"
              class="hover:bg-ice-blue/60 transition-colors"
            >
              <td class="py-3 px-4 text-center">
                <input
                  type="checkbox"
                  :value="biz.id"
                  v-model="selectedIds"
                  class="rounded border-border-default text-primary focus:ring-primary/20"
                />
              </td>
              <td class="py-3 px-4">
                <div class="flex items-start gap-2">
                  <div>
                    <span class="font-mono text-mono-data text-slate-secondary text-[11px]">#{{ biz.id }}</span>
                    <router-link
                      :to="`/businesses/${biz.id}`"
                      class="font-sans text-body-semibold text-dark-navy hover:text-bps-blue-primary transition-colors block"
                    >
                      {{ biz.original_name }}
                    </router-link>
                    <div class="flex items-center gap-1.5 flex-wrap mt-0.5">
                      <p class="font-sans text-xs text-slate-secondary truncate max-w-xs">
                        {{ biz.address || biz.normalized_address || 'Belum ada alamat' }}
                      </p>
                      <span
                        v-if="biz.scraping_no_coord_attempts > 0"
                        class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200 shrink-0"
                      >
                        ⚠️ {{ biz.scraping_no_coord_attempts }}x Gagal
                      </span>
                    </div>
                  </div>
                </div>
              </td>
              <td class="py-3 px-4">
                <p class="font-mono text-mono-data text-dark-navy text-xs">{{ biz.sls?.sls_code || biz.sls_code || '-' }}</p>
                <p class="font-sans text-xs text-slate-secondary">{{ biz.sls?.sls_name || 'SLS Belum Terdaftar' }}</p>
              </td>
              <td class="py-3 px-4">
                <div v-if="hasMappedCoordinate(biz)">
                  <span class="font-mono text-xs text-bps-blue-primary bg-soft-blue px-2 py-0.5 rounded-lg inline-block font-semibold">
                    {{ biz.latitude?.toFixed(5) }}, {{ biz.longitude?.toFixed(5) }}
                  </span>
                </div>
                <div v-else>
                  <span class="text-xs text-slate-secondary italic">Belum Ada Titik</span>
                </div>
              </td>
              <td class="py-3 px-4">
                <span
                  class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold"
                  :class="biz.location_status === 'FOUND'
                    ? 'bg-soft-green text-bps-green-success'
                    : biz.location_status === 'NOT_FOUND'
                    ? 'bg-error-container text-error'
                    : 'bg-soft-orange text-secondary'"
                >
                  <span class="material-symbols-outlined text-xs">
                    {{ biz.location_status === 'FOUND' ? 'check_circle' : biz.location_status === 'NOT_FOUND' ? 'cancel' : 'pending' }}
                  </span>
                  <span>{{ locationStatusLabel(biz.location_status) }}</span>
                </span>
              </td>
              <td class="py-3 px-4">
                <span
                  class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold"
                  :class="validationStatusBadgeClass(biz.validation_status)"
                >
                  {{ validationStatusLabel(biz.validation_status) }}
                </span>
              </td>
              <td class="py-3 px-4">
                <div class="flex flex-col gap-1">
                  <div class="flex items-center gap-2">
                    <span
                      class="font-mono text-xs font-bold"
                      :class="Number(confidencePercent(biz.location_confidence)) >= 70 ? 'text-bps-green-success' : 'text-bps-orange-secondary'"
                    >
                      {{ confidenceText(biz.location_confidence) }}
                    </span>
                    <div v-if="confidencePercent(biz.location_confidence) !== null" class="w-14 h-1.5 bg-border-default rounded-full overflow-hidden">
                      <div
                        class="h-full rounded-full"
                        :class="Number(confidencePercent(biz.location_confidence)) >= 70 ? 'bg-bps-green-success' : 'bg-bps-orange-secondary'"
                        :style="{ width: confidencePercent(biz.location_confidence) + '%' }"
                      ></div>
                    </div>
                  </div>
                  <span v-if="biz.location_provenance?.provider_label" class="text-[10px] text-slate-secondary">
                    {{ biz.location_provenance.provider_label }}
                  </span>
                </div>
              </td>
              <td class="py-3 px-4 text-right">
                <div class="flex items-center justify-end gap-1.5">
                  <router-link
                    :to="`/businesses/${biz.id}`"
                    class="p-1.5 text-bps-blue-primary hover:bg-soft-blue rounded-lg transition-colors"
                    title="Lihat Detail & Peta"
                  >
                    <span class="material-symbols-outlined text-lg">visibility</span>
                  </router-link>
                  <button
                    @click="handleSingleDelete(biz)"
                    class="p-1.5 text-slate-secondary hover:text-error hover:bg-error-container/40 rounded-lg transition-colors"
                    title="Hapus Usaha"
                  >
                    <span class="material-symbols-outlined text-lg">delete</span>
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Pagination Footer -->
      <div class="px-6 py-4 border-t border-border-default flex flex-col sm:flex-row items-center justify-between gap-4 bg-surface-white">
        <p class="font-sans text-xs text-slate-secondary">
          Menampilkan <span class="font-bold text-dark-navy">{{ paginationMeta.from || 0 }}</span> -
          <span class="font-bold text-dark-navy">{{ paginationMeta.to || 0 }}</span> dari
          <span class="font-bold text-dark-navy">{{ paginationMeta.total || 0 }}</span> usaha
        </p>

        <div class="flex items-center gap-1.5">
          <button
            @click="fetchBusinesses(paginationMeta.current_page - 1)"
            :disabled="paginationMeta.current_page <= 1"
            class="px-3 py-1.5 rounded-lg border border-border-default text-xs font-semibold text-slate-secondary hover:bg-ice-blue transition-colors disabled:opacity-40"
          >
            Sebelumnya
          </button>
          <span class="px-3 py-1.5 text-xs font-bold text-dark-navy bg-ice-blue rounded-lg border border-border-default">
            Hal. {{ paginationMeta.current_page || 1 }} / {{ paginationMeta.last_page || 1 }}
          </span>
          <button
            @click="fetchBusinesses(paginationMeta.current_page + 1)"
            :disabled="paginationMeta.current_page >= paginationMeta.last_page"
            class="px-3 py-1.5 rounded-lg border border-border-default text-xs font-semibold text-slate-secondary hover:bg-ice-blue transition-colors disabled:opacity-40"
          >
            Berikutnya
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import http from '../api/http';
import CustomSelect, { type SelectOption } from '../components/CustomSelect.vue';
import { useModal } from '../composables/useModal';
import { useToast } from '../composables/useToast';
import { confidencePercent, confidenceText, hasMappedCoordinate, locationStatusLabel, validationStatusLabel } from '../utils/businessPresentation';

const route = useRoute();
const router = useRouter();
const modal = useModal();
const toast = useToast();

const STORAGE_KEY = 'bps_businesses_filter_state';

const businesses = ref<any[]>([]);
const loading = ref(false);
const searchQuery = ref('');
const locationStatusFilter = ref('');
const attemptsFilter = ref('');
const confidenceRangeFilter = ref('');
const validationStatusFilter = ref('');
const perPage = ref(28);
const selectedIds = ref<number[]>([]);
const bulkDeleting = ref(false);

const locationStatusOptions: SelectOption[] = [
  { value: '', label: 'Lokasi: All' },
  { value: 'FOUND', label: 'FOUND' },
  { value: 'PENDING', label: 'PENDING' },
  { value: 'NOT_FOUND', label: 'NOT_FOUND' },
];

const attemptsOptions: SelectOption[] = [
  { value: '', label: 'Percobaan: All' },
  { value: '0', label: '0x' },
  { value: '1', label: 'x1' },
  { value: '2', label: 'x2' },
  { value: 'gte3', label: 'x3' },
];

const confidenceRangeOptions: SelectOption[] = [
  { value: '', label: 'Akurasi: All' },
  { value: '100', label: '100%' },
  { value: '90-99', label: '90% – 99%' },
  { value: '80-89', label: '80% – 89%' },
  { value: '70-79', label: '70% – 79%' },
  { value: '60-69', label: '60% – 69%' },
  { value: '50-60', label: '50% – 60%' },
  { value: 'under50', label: '< 50%' },
  { value: '0-59', label: '≤ 59%' },
  { value: 'gte80', label: '≥ 80%' },
  { value: 'unrated', label: 'Tanpa Skor' },
];

const validationStatusOptions: SelectOption[] = [
  { value: '', label: 'Validasi: All' },
  { value: 'VALID', label: 'VALID' },
  { value: 'DRAFT', label: 'DRAFT' },
  { value: 'INVALID', label: 'INVALID' },
  { value: 'CLOSED_PERMANENTLY', label: 'TOKO TUTUP PERMANEN' },
  { value: 'AMBIGUOUS', label: 'AMBIGU' },
];

function validationStatusBadgeClass(status: string | null | undefined): string {
  if (status === 'VALID') return 'bg-soft-green text-bps-green-success';
  if (status === 'INVALID') return 'bg-error-container text-error';
  if (status === 'CLOSED_PERMANENTLY') return 'bg-orange-50 text-orange-700 border border-orange-200';
  if (status === 'AMBIGUOUS') return 'bg-violet-50 text-violet-700 border border-violet-200';

  return 'bg-ice-blue text-slate-secondary border border-border-default';
}

const perPageOptions: SelectOption[] = [
  { value: 10, label: '10 / hal' },
  { value: 28, label: '28 / hal' },
  { value: 50, label: '50 / hal' },
  { value: 100, label: '100 / hal' },
];

const paginationMeta = ref({
  current_page: 1,
  last_page: 1,
  from: 0,
  to: 0,
  total: 0,
});

const hasActiveFilters = computed(() => {
  return !!(
    searchQuery.value || 
    locationStatusFilter.value || 
    attemptsFilter.value || 
    confidenceRangeFilter.value || 
    validationStatusFilter.value || 
    perPage.value !== 28
  );
});

const isAllSelected = computed(() => {
  return businesses.value.length > 0 && selectedIds.value.length === businesses.value.length;
});

function toggleSelectAll(event: any) {
  if (event.target.checked) {
    selectedIds.value = businesses.value.map(b => b.id);
  } else {
    selectedIds.value = [];
  }
}

function clearSelection() {
  selectedIds.value = [];
}

function saveStateToStorage(page: number) {
  try {
    const state = {
      q: searchQuery.value || undefined,
      location_status: locationStatusFilter.value || undefined,
      no_coord_attempts: attemptsFilter.value || undefined,
      confidence_range: confidenceRangeFilter.value || undefined,
      validation_status: validationStatusFilter.value || undefined,
      per_page: perPage.value !== 28 ? perPage.value : undefined,
      page: page > 1 ? page : undefined,
    };
    sessionStorage.setItem(STORAGE_KEY, JSON.stringify(state));
  } catch (e) {
    console.error('Failed to save filter state to sessionStorage', e);
  }
}

function syncRouteQuery(page: number) {
  const query: Record<string, any> = {};
  if (searchQuery.value) query.q = searchQuery.value;
  if (locationStatusFilter.value) query.location_status = locationStatusFilter.value;
  if (attemptsFilter.value) query.no_coord_attempts = attemptsFilter.value;
  if (confidenceRangeFilter.value) query.confidence_range = confidenceRangeFilter.value;
  if (validationStatusFilter.value) query.validation_status = validationStatusFilter.value;
  if (perPage.value && perPage.value !== 28) query.per_page = perPage.value;
  if (page > 1) query.page = page;

  saveStateToStorage(page);

  router.replace({ query }).catch(() => {});
}

function initFiltersFromState(): number {
  const query = route.query;
  let saved: any = null;

  try {
    const raw = sessionStorage.getItem(STORAGE_KEY);
    if (raw) saved = JSON.parse(raw);
  } catch (e) {
    saved = null;
  }

  const hasRouteParams = Object.keys(query).length > 0;
  
  if (hasRouteParams) {
    searchQuery.value = (query.q as string) || '';
    locationStatusFilter.value = (query.location_status as string) || '';
    attemptsFilter.value = (query.no_coord_attempts as string) || '';
    confidenceRangeFilter.value = (query.confidence_range as string) || '';
    validationStatusFilter.value = (query.validation_status as string) || '';
    perPage.value = Number(query.per_page) || 28;
    const pageNum = Number(query.page) || 1;
    saveStateToStorage(pageNum);
    return pageNum;
  } else if (saved) {
    searchQuery.value = saved.q || '';
    locationStatusFilter.value = saved.location_status || '';
    attemptsFilter.value = saved.no_coord_attempts || '';
    confidenceRangeFilter.value = saved.confidence_range || '';
    validationStatusFilter.value = saved.validation_status || '';
    perPage.value = Number(saved.per_page) || 28;
    const pageNum = Number(saved.page) || 1;
    syncRouteQuery(pageNum);
    return pageNum;
  }
  return 1;
}

function resetFilters() {
  searchQuery.value = '';
  locationStatusFilter.value = '';
  attemptsFilter.value = '';
  confidenceRangeFilter.value = '';
  validationStatusFilter.value = '';
  perPage.value = 28;
  try {
    sessionStorage.removeItem(STORAGE_KEY);
  } catch (e) {}
  fetchBusinesses(1);
}

let searchTimer: any = null;
function handleSearch() {
  clearTimeout(searchTimer);
  searchTimer = setTimeout(() => {
    fetchBusinesses(1);
  }, 350);
}

async function fetchBusinesses(page = 1) {
  loading.value = true;
  syncRouteQuery(page);

  try {
    const params: any = {
      page,
      per_page: perPage.value,
    };
    if (searchQuery.value) {
      params.q = searchQuery.value;
    }
    if (locationStatusFilter.value) {
      params.location_status = locationStatusFilter.value;
    }
    if (attemptsFilter.value) {
      params.no_coord_attempts = attemptsFilter.value;
    }
    if (confidenceRangeFilter.value) {
      params.confidence_range = confidenceRangeFilter.value;
    }
    if (validationStatusFilter.value) {
      params.validation_status = validationStatusFilter.value;
    }

    const res = await http.get('/businesses', { params });
    if (res.data?.data) {
      businesses.value = res.data.data;
      paginationMeta.value = {
        current_page: res.data.meta?.current_page || 1,
        last_page: res.data.meta?.last_page || 1,
        from: res.data.meta?.from || 0,
        to: res.data.meta?.to || 0,
        total: res.data.meta?.total || 0,
      };
    }
  } catch (err) {
    console.error('Error fetching businesses:', err);
  } finally {
    loading.value = false;
  }
}

async function handleSingleDelete(biz: any) {
  const confirmed = await modal.confirm({
    title: 'Hapus Data Usaha',
    message: `Apakah Anda yakin ingin menghapus data usaha "${biz.original_name}" secara permanen dari basis data?`,
    type: 'danger',
    icon: 'delete_forever',
    confirmText: 'Ya, Hapus Data',
    cancelText: 'Batal',
  });

  if (confirmed) {
    try {
      await http.delete(`/businesses/${biz.id}`);
      toast.success(`Data usaha "${biz.original_name}" berhasil dihapus.`);
      fetchBusinesses(paginationMeta.value.current_page);
    } catch (err: any) {
      toast.error(err.response?.data?.message || 'Gagal menghapus data usaha.');
    }
  }
}

async function handleBulkDelete() {
  if (!selectedIds.value.length) return;
  const count = selectedIds.value.length;
  const confirmed = await modal.confirm({
    title: 'Hapus Massal Data Usaha',
    message: `Apakah Anda yakin ingin menghapus ${count} data usaha terpilih secara permanen? Tindakan ini tidak dapat dibatalkan.`,
    type: 'danger',
    icon: 'delete_sweep',
    confirmText: `Ya, Hapus ${count} Data`,
    cancelText: 'Batal',
  });

  if (confirmed) {
    bulkDeleting.value = true;
    try {
      await http.post('/businesses/bulk-delete', { ids: selectedIds.value });
      selectedIds.value = [];
      toast.success(`${count} data usaha berhasil dihapus.`);
      fetchBusinesses(1);
    } catch (err: any) {
      toast.error(err.response?.data?.message || 'Gagal menghapus data usaha terpilih.');
    } finally {
      bulkDeleting.value = false;
    }
  }
}

onMounted(() => {
  const targetPage = initFiltersFromState();
  fetchBusinesses(targetPage);
});
</script>
