<template>
  <div class="space-y-6 max-w-7xl mx-auto pb-12">
    <!-- Header Section -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-surface-white border border-border-default rounded-2xl p-6 elevation-sm">
      <div class="space-y-1">
        <div class="flex items-center gap-2.5">
          <div class="w-10 h-10 rounded-xl bg-bps-blue-primary/10 text-bps-blue-primary flex items-center justify-center">
            <span class="material-symbols-outlined text-2xl">rule</span>
          </div>
          <div>
            <h1 class="font-headline text-headline-lg font-bold text-dark-navy">Audit Logs & Rekam Jejak Sistem</h1>
            <p class="font-sans text-xs text-slate-secondary">
              Jejak audit immutable untuk setiap aksi login, verifikasi lapangan, pembersihan data, dan modifikasi sistem.
            </p>
          </div>
        </div>
      </div>

      <!-- Quick Action / Link to Leaderboard -->
      <div class="flex items-center gap-2">
        <router-link
          to="/leaderboard"
          class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-ice-blue hover:bg-pastel-blue/20 text-dark-navy border border-border-default rounded-xl font-sans text-xs font-bold transition-all shadow-xs"
        >
          <span class="material-symbols-outlined text-base text-secondary">military_tech</span>
          <span>Buka Leaderboard</span>
        </router-link>

        <button
          @click="loadLogs(currentPage)"
          :disabled="loading"
          class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-surface-white border border-border-default rounded-xl text-dark-navy font-sans text-xs font-bold hover:bg-ice-blue transition-all disabled:opacity-50 shadow-xs"
        >
          <span class="material-symbols-outlined text-base" :class="{ 'animate-spin': loading }">refresh</span>
          <span>Segarkan Log</span>
        </button>
      </div>
    </div>

    <!-- Filter & Controls Toolbar -->
    <div class="bg-surface-white border border-border-default rounded-2xl p-4 elevation-sm flex flex-col md:flex-row md:items-center justify-between gap-3">
      <!-- Search & Action Filter -->
      <div class="flex items-center gap-2.5 flex-1 flex-wrap">
        <!-- Search input -->
        <div class="relative flex-1 min-w-[200px] max-w-md">
          <input
            type="text"
            v-model="searchQuery"
            @input="onSearchInput"
            placeholder="Cari user, aksi, ID entitas..."
            class="w-full pl-8 pr-3 py-2 text-xs bg-ice-blue/60 border border-border-default rounded-xl text-dark-navy placeholder-slate-400 focus:bg-white focus:outline-none focus:ring-1 focus:ring-bps-blue-primary"
          />
          <span class="material-symbols-outlined absolute left-2.5 top-2.5 text-sm text-slate-400">search</span>
        </div>

        <!-- Action Filter Select -->
        <select
          v-model="filterAction"
          @change="loadLogs(1)"
          class="px-3 py-2 text-xs bg-ice-blue/60 border border-border-default rounded-xl text-dark-navy focus:bg-white focus:outline-none focus:ring-1 focus:ring-bps-blue-primary font-sans font-medium"
        >
          <option value="">Semua Jenis Aksi</option>
          <option value="FIELD_VERIFICATION_SUBMITTED">Verifikasi Lapangan</option>
          <option value="BUSINESS_BULK_MERGED">Penggabungan Duplikat</option>
          <option value="SCRAPER_INGEST_RECEIVED">Scraping Ingest</option>
          <option value="IMPORT_COMMITTED">Import Committed</option>
          <option value="LOGIN">Login</option>
          <option value="USER_CREATED">User Created</option>
        </select>
      </div>

      <!-- Rows Per Page Selector -->
      <div class="flex items-center gap-1.5 text-xs text-slate-secondary font-sans self-end md:self-auto">
        <span>Tampilkan:</span>
        <div class="inline-flex bg-ice-blue rounded-lg p-0.5 border border-border-default">
          <button
            v-for="size in [10, 25, 50, 100]"
            :key="size"
            @click="changePerPage(size)"
            class="px-2.5 py-1 rounded text-[11px] font-bold transition-all"
            :class="perPage === size ? 'bg-bps-blue-primary text-white shadow-2xs' : 'text-slate-secondary hover:text-dark-navy'"
          >
            {{ size }}
          </button>
        </div>
        <span>baris</span>
      </div>
    </div>

    <!-- Logs Table -->
    <div class="bg-surface-white border border-border-default rounded-2xl overflow-hidden elevation-sm">
      <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse font-sans text-xs">
          <thead>
            <tr class="bg-ice-blue border-b border-border-default">
              <th class="py-3 px-4 uppercase text-slate-secondary font-bold text-[10px] w-48">Waktu Kejadian</th>
              <th class="py-3 px-4 uppercase text-slate-secondary font-bold text-[10px]">Aktor / Pengguna</th>
              <th class="py-3 px-4 uppercase text-slate-secondary font-bold text-[10px]">Aksi Terlaksana</th>
              <th class="py-3 px-4 uppercase text-slate-secondary font-bold text-[10px]">Entitas Target</th>
              <th class="py-3 px-4 uppercase text-slate-secondary font-bold text-[10px] text-right">Detail Perubahan</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-border-default">
            <!-- Loading row -->
            <tr v-if="loading && logs.length === 0" class="text-center">
              <td colspan="5" class="py-12 text-xs text-slate-secondary">
                <span class="material-symbols-outlined text-2xl text-bps-blue-primary animate-spin mb-1">progress_activity</span>
                <p>Memuat catatan log sistem...</p>
              </td>
            </tr>

            <!-- Empty state -->
            <tr v-else-if="logs.length === 0" class="text-center">
              <td colspan="5" class="py-12 text-xs text-slate-secondary italic">
                Tidak ditemukan catatan log aktivitas sesuai kriteria pencarian.
              </td>
            </tr>

            <!-- Data Rows -->
            <tr
              v-for="log in logs"
              :key="log.id"
              class="hover:bg-ice-blue/40 transition-colors"
            >
              <!-- Formatted Timestamp -->
              <td class="py-3 px-4 font-sans text-xs text-dark-navy">
                <span class="font-bold block">{{ formatFullDate(log.created_at) }}</span>
                <span class="text-[10px] text-slate-secondary">{{ formatRelativeTime(log.created_at) }}</span>
              </td>

              <!-- User / Actor -->
              <td class="py-3 px-4">
                <div class="flex items-center gap-2">
                  <div class="w-6 h-6 rounded-full bg-bps-blue-primary text-white font-bold text-[10px] flex items-center justify-center shrink-0">
                    {{ (log.user?.name || 'A').charAt(0).toUpperCase() }}
                  </div>
                  <div>
                    <span class="font-bold text-dark-navy block">{{ log.user?.name || 'Sistem / Anonim' }}</span>
                    <span v-if="log.user?.email" class="text-[10px] text-slate-secondary block">{{ log.user.email }}</span>
                  </div>
                </div>
              </td>

              <!-- Action Badge -->
              <td class="py-3 px-4">
                <span
                  class="px-2.5 py-1 rounded-full text-[10px] font-bold border inline-flex items-center gap-1"
                  :class="getActionBadgeStyle(log.action)"
                >
                  <span class="material-symbols-outlined text-[12px]">{{ getActionIcon(log.action) }}</span>
                  <span>{{ formatActionLabel(log.action) }}</span>
                </span>
              </td>

              <!-- Entity -->
              <td class="py-3 px-4 font-medium text-dark-navy">
                <span class="px-2 py-0.5 rounded bg-ice-blue text-slate-secondary font-mono text-[11px] border border-border-default">
                  {{ log.entity_type }} #{{ log.entity_id }}
                </span>
              </td>

              <!-- Changes / JSON Inspector -->
              <td class="py-3 px-4 text-right">
                <button
                  @click="openDetailsModal(log)"
                  class="inline-flex items-center gap-1 px-2.5 py-1 bg-ice-blue hover:bg-pastel-blue/30 text-bps-blue-primary border border-border-default rounded-lg text-[11px] font-bold transition-all"
                >
                  <span class="material-symbols-outlined text-xs">code</span>
                  <span>Inspeksi</span>
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Pagination Footer -->
      <div v-if="totalPages > 1" class="p-4 border-t border-border-default bg-surface-white flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <p class="font-sans text-xs text-slate-secondary">
          Menampilkan <b>{{ ((currentPage - 1) * perPage) + 1 }}</b> - <b>{{ Math.min(currentPage * perPage, totalLogs) }}</b> dari <b>{{ totalLogs.toLocaleString('id-ID') }}</b> log aktivitas
        </p>

        <div class="flex items-center gap-1">
          <button
            @click="loadLogs(currentPage - 1)"
            :disabled="currentPage <= 1"
            class="px-2.5 py-1 text-xs font-bold rounded-lg border border-border-default bg-ice-blue hover:bg-white text-dark-navy disabled:opacity-40 transition-all"
          >
            Prev
          </button>
          <span class="px-3 py-1 text-xs font-bold text-dark-navy">
            Halaman {{ currentPage }} / {{ totalPages }}
          </span>
          <button
            @click="loadLogs(currentPage + 1)"
            :disabled="currentPage >= totalPages"
            class="px-2.5 py-1 text-xs font-bold rounded-lg border border-border-default bg-ice-blue hover:bg-white text-dark-navy disabled:opacity-40 transition-all"
          >
            Next
          </button>
        </div>
      </div>
    </div>

    <!-- Log Details Modal / Inspector -->
    <div
      v-if="selectedLog"
      class="fixed inset-0 z-50 flex items-center justify-center bg-dark-navy/60 backdrop-blur-xs p-4"
      @click.self="selectedLog = null"
    >
      <div class="bg-surface-white border border-border-default rounded-3xl shadow-2xl max-w-2xl w-full p-6 space-y-4 max-h-[90vh] flex flex-col">
        <!-- Modal Header -->
        <div class="flex items-center justify-between border-b border-border-default pb-3">
          <div class="flex items-center gap-2">
            <span class="material-symbols-outlined text-bps-blue-primary text-xl">data_object</span>
            <div>
              <h3 class="font-headline font-bold text-dark-navy text-sm">
                Inspeksi Log #{{ selectedLog.id }}
              </h3>
              <p class="text-[11px] text-slate-secondary">Detail payload & rekam jejak audit perubahan database</p>
            </div>
          </div>
          <button @click="selectedLog = null" class="text-slate-secondary hover:text-dark-navy p-1 rounded-lg hover:bg-ice-blue">
            <span class="material-symbols-outlined">close</span>
          </button>
        </div>

        <!-- Meta Summary Grid -->
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 p-3.5 bg-ice-blue/60 border border-border-default rounded-2xl text-xs font-sans">
          <div>
            <span class="text-[10px] uppercase font-bold text-slate-secondary block">Waktu</span>
            <span class="font-bold text-dark-navy">{{ formatFullDate(selectedLog.created_at) }}</span>
          </div>
          <div>
            <span class="text-[10px] uppercase font-bold text-slate-secondary block">Aktor / User</span>
            <span class="font-bold text-dark-navy">{{ selectedLog.user?.name || 'Sistem / Anonim' }}</span>
          </div>
          <div>
            <span class="text-[10px] uppercase font-bold text-slate-secondary block">Jenis Aksi</span>
            <span class="font-bold text-bps-blue-primary">{{ selectedLog.action }}</span>
          </div>
          <div>
            <span class="text-[10px] uppercase font-bold text-slate-secondary block">Entitas Target</span>
            <span class="font-mono font-bold text-dark-navy">{{ selectedLog.entity_type }} #{{ selectedLog.entity_id }}</span>
          </div>
        </div>

        <!-- Network & Device Info -->
        <div v-if="selectedLog.ip_address || selectedLog.user_agent" class="p-3 bg-surface-white border border-border-default rounded-xl text-[11px] font-sans space-y-1">
          <div v-if="selectedLog.ip_address" class="flex items-center gap-2">
            <span class="text-slate-secondary font-bold">IP Address:</span>
            <span class="font-mono bg-ice-blue px-2 py-0.5 rounded text-dark-navy">{{ selectedLog.ip_address }}</span>
          </div>
          <div v-if="selectedLog.user_agent" class="flex items-start gap-2">
            <span class="text-slate-secondary font-bold shrink-0">User Agent:</span>
            <span class="text-slate-secondary truncate text-[10px] font-mono">{{ selectedLog.user_agent }}</span>
          </div>
        </div>

        <!-- Inspector Payload Content -->
        <div class="flex-1 overflow-y-auto space-y-4 pr-1">
          <!-- After JSON (Payload Baru) -->
          <div class="space-y-1.5">
            <div class="flex items-center justify-between">
              <span class="font-bold text-xs text-dark-navy flex items-center gap-1">
                <span class="material-symbols-outlined text-bps-green-success text-sm">check_circle</span>
                Payload / Perubahan Setelah Aksi (after_json):
              </span>
              <button
                @click="copyPayload(selectedLog.after_json || selectedLog.after || {})"
                class="text-[10px] font-bold text-bps-blue-primary hover:underline flex items-center gap-0.5"
              >
                <span class="material-symbols-outlined text-xs">content_copy</span> Salin
              </button>
            </div>

            <!-- Formatted Table for JSON if object -->
            <div v-if="hasKeys(selectedLog.after_json || selectedLog.after)" class="border border-border-default rounded-xl overflow-hidden text-xs">
              <table class="w-full text-left border-collapse">
                <tbody class="divide-y divide-border-default">
                  <tr v-for="(val, key) in (selectedLog.after_json || selectedLog.after || {})" :key="key" class="hover:bg-ice-blue/30">
                    <td class="py-1.5 px-3 font-mono font-bold text-dark-navy bg-ice-blue/50 w-1/3 text-[11px]">{{ key }}</td>
                    <td class="py-1.5 px-3 font-mono text-[11px] text-dark-navy break-all">
                      <span v-if="val === null" class="italic text-slate-400">null</span>
                      <span v-else-if="typeof val === 'boolean'" :class="val ? 'text-bps-green-success font-bold' : 'text-error font-bold'">{{ val }}</span>
                      <span v-else-if="typeof val === 'object'">{{ JSON.stringify(val) }}</span>
                      <span v-else>{{ val }}</span>
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>

            <pre v-else class="bg-dark-navy text-pastel-green p-3.5 rounded-xl font-mono text-[11px] overflow-x-auto leading-relaxed border border-slate-700">{{ JSON.stringify(selectedLog.after_json || selectedLog.after || {}, null, 2) }}</pre>
          </div>

          <!-- Before JSON (Kondisi Sebelumnya) -->
          <div v-if="hasKeys(selectedLog.before_json || selectedLog.before)" class="space-y-1.5 pt-2 border-t border-border-default">
            <span class="font-bold text-xs text-dark-navy flex items-center gap-1">
              <span class="material-symbols-outlined text-secondary text-sm">history</span>
              Kondisi Sebelumnya (before_json):
            </span>

            <div class="border border-border-default rounded-xl overflow-hidden text-xs">
              <table class="w-full text-left border-collapse">
                <tbody class="divide-y divide-border-default">
                  <tr v-for="(val, key) in (selectedLog.before_json || selectedLog.before || {})" :key="key" class="hover:bg-ice-blue/30">
                    <td class="py-1.5 px-3 font-mono font-bold text-slate-secondary bg-ice-blue/50 w-1/3 text-[11px]">{{ key }}</td>
                    <td class="py-1.5 px-3 font-mono text-[11px] text-slate-secondary break-all">
                      <span v-if="val === null" class="italic text-slate-400">null</span>
                      <span v-else-if="typeof val === 'object'">{{ JSON.stringify(val) }}</span>
                      <span v-else>{{ val }}</span>
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
        </div>

        <!-- Modal Footer -->
        <div class="pt-2 border-t border-border-default flex justify-end">
          <button
            @click="selectedLog = null"
            class="px-5 py-2 bg-bps-blue-primary hover:bg-bps-blue-hover text-white font-bold text-xs rounded-xl shadow-xs"
          >
            Tutup Inspeksi
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue';
import http from '../api/http';

const logs = ref<any[]>([]);
const loading = ref(false);
const currentPage = ref(1);
const totalPages = ref(1);
const totalLogs = ref(0);
const perPage = ref(25);
const searchQuery = ref('');
const filterAction = ref('');
const selectedLog = ref<any | null>(null);
let searchDebounce: ReturnType<typeof setTimeout> | null = null;

function onSearchInput() {
  if (searchDebounce) clearTimeout(searchDebounce);
  searchDebounce = setTimeout(() => {
    loadLogs(1);
  }, 350);
}

function changePerPage(size: number) {
  perPage.value = size;
  loadLogs(1);
}

async function loadLogs(page = 1) {
  loading.value = true;
  currentPage.value = page;
  try {
    const params: any = {
      page,
      per_page: perPage.value,
    };
    if (searchQuery.value.trim()) params.q = searchQuery.value.trim();
    if (filterAction.value) params.action = filterAction.value;

    const res = await http.get('/audit-logs', { params });
    if (res.data?.data) {
      logs.value = res.data.data;
      if (res.data.meta) {
        currentPage.value = res.data.meta.current_page || page;
        totalPages.value = res.data.meta.last_page || 1;
        totalLogs.value = res.data.meta.total || logs.value.length;
      }
    }
  } catch (err) {
    console.error('Error loading audit logs:', err);
  } finally {
    loading.value = false;
  }
}

function openDetailsModal(log: any) {
  selectedLog.value = log;
}

function formatFullDate(isoString: string): string {
  if (!isoString) return '-';
  try {
    const date = new Date(isoString);
    return date.toLocaleDateString('id-ID', {
      day: '2-digit',
      month: 'short',
      year: 'numeric',
      hour: '2-digit',
      minute: '2-digit',
      second: '2-digit',
    });
  } catch {
    return isoString;
  }
}

function formatRelativeTime(isoString: string): string {
  if (!isoString) return '';
  try {
    const date = new Date(isoString);
    const diffSec = Math.floor((Date.now() - date.getTime()) / 1000);
    if (diffSec < 60) return `${diffSec} dtk lalu`;
    const diffMin = Math.floor(diffSec / 60);
    if (diffMin < 60) return `${diffMin} mnt lalu`;
    const diffHours = Math.floor(diffMin / 60);
    if (diffHours < 24) return `${diffHours} jam lalu`;
    const diffDays = Math.floor(diffHours / 24);
    return `${diffDays} hari lalu`;
  } catch {
    return '';
  }
}

function formatActionLabel(action: string): string {
  const labels: Record<string, string> = {
    FIELD_VERIFICATION_SUBMITTED: 'Verifikasi Lapangan',
    BUSINESS_BULK_MERGED: 'Merge Duplikat',
    SCRAPER_INGEST_RECEIVED: 'Scraper Ingest',
    SCRAPER_NO_COORD_REPORTED: 'No Coord Report',
    IMPORT_COMMITTED: 'Import Dataset',
    IMPORT_UPLOADED: 'Upload File Excel',
    LOGIN: 'Sesi Login',
    USER_CREATED: 'User Baru',
    USER_PASSWORD_RESET: 'Reset Password',
    EXTENSION_PAIRING_CREATED: 'Pairing Baru',
    EXTENSION_PAIRING_CONSUMED: 'Pairing Terhubung',
    EXTENSION_PAIRING_REVOKED: 'Pairing Dicabut',
  };
  return labels[action] || action.replace(/_/g, ' ');
}

function getActionIcon(action: string): string {
  if (action.includes('VERIFICATION')) return 'verified';
  if (action.includes('MERGE')) return 'merge';
  if (action.includes('SCRAPER')) return 'travel_explore';
  if (action.includes('IMPORT')) return 'upload_file';
  if (action.includes('LOGIN')) return 'login';
  if (action.includes('USER')) return 'person';
  if (action.includes('PAIRING')) return 'link';
  return 'event_note';
}

function getActionBadgeStyle(action: string): string {
  if (action.includes('VERIFICATION')) return 'bg-soft-green text-bps-green-success border-pastel-green';
  if (action.includes('MERGE')) return 'bg-soft-orange text-secondary border-pastel-orange';
  if (action.includes('SCRAPER')) return 'bg-soft-blue text-bps-blue-primary border-primary-fixed-dim/40';
  if (action.includes('IMPORT')) return 'bg-purple-100 text-purple-800 border-purple-200';
  if (action.includes('LOGIN')) return 'bg-ice-blue text-dark-navy border-border-default';
  return 'bg-ice-blue text-slate-secondary border-border-default';
}

function hasKeys(obj: any): boolean {
  if (!obj || typeof obj !== 'object') return false;
  return Object.keys(obj).length > 0;
}

function copyPayload(data: any) {
  navigator.clipboard.writeText(JSON.stringify(data, null, 2));
  alert('Data JSON berhasil disalin ke clipboard.');
}

onMounted(() => {
  loadLogs(1);
});
</script>
