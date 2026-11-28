<template>
  <div class="space-y-6 max-w-6xl mx-auto">
    <!-- Header Section -->
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-end gap-4">
      <div>
        <h1 class="font-headline text-headline-lg font-extrabold text-dark-navy tracking-tight">
          Google Maps Scraper Assistant
        </h1>
        <p class="font-sans text-body-regular text-slate-secondary mt-0.5">
          Asisten otomatisasi pencarian spasial Google Maps via Chrome Extension BPS Kota Palu.
        </p>
      </div>

      <div class="flex items-center gap-2.5">
        <button
          @click="createPairing"
          class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-bps-green-success text-white rounded-xl font-sans text-xs font-bold hover:bg-bps-green-dark transition-colors"
        >
          <span class="material-symbols-outlined text-base">link</span>
          <span>Hubungkan Extension</span>
        </button>
        <button
          @click="loadQueue(true)"
          class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-surface-white border border-border-default rounded-xl text-dark-navy font-sans text-xs font-semibold hover:bg-ice-blue transition-colors elevation-sm"
        >
          <span class="material-symbols-outlined text-base">refresh</span>
          <span>Perbarui Antrean</span>
        </button>
        <button
          type="button"
          :disabled="downloadingExtension"
          :aria-busy="downloadingExtension"
          class="inline-flex items-center gap-2 px-4 py-2 bg-bps-blue-primary hover:bg-bps-blue-hover text-white rounded-xl font-sans text-xs font-bold transition-all elevation-sm shadow-xs disabled:cursor-wait disabled:opacity-60"
          @click="downloadExtension"
        >
          <span class="material-symbols-outlined text-base" :class="{ 'animate-spin': downloadingExtension }">{{ downloadingExtension ? 'progress_activity' : 'download_for_offline' }}</span>
          <span>{{ downloadingExtension ? 'Mengunduh Extension...' : 'Unduh Chrome Extension (.ZIP)' }}</span>
        </button>
      </div>
    </div>

    <!-- Overview Bento Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
      <!-- Left Column: Queue Status & Extension Guide (Span 2) -->
      <div class="lg:col-span-2 space-y-6">
        <!-- Live Queue Monitor Card -->
        <div class="bg-surface-white border border-border-default rounded-2xl p-6 elevation-sm">
          <div class="flex items-center justify-between mb-5 border-b border-border-default pb-3">
            <div class="flex items-center gap-2">
              <span class="material-symbols-outlined text-bps-blue-primary text-xl">radar</span>
              <h2 class="font-headline text-headline-md font-bold text-dark-navy">Status Antrean Pencarian Spasial</h2>
            </div>
            <div class="flex items-center gap-2">
              <span
                v-if="activeWorkers > 0"
                class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-soft-green text-bps-green-success border border-pastel-green"
              >
                <span class="w-2 h-2 rounded-full bg-bps-green-success animate-pulse"></span>
                <span>{{ activeWorkers }} Worker Aktif</span>
              </span>
              <span
                class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider"
                :class="[
                  totalUnmapped > 0
                    ? 'bg-soft-orange text-secondary border border-pastel-orange'
                    : 'bg-soft-green text-bps-green-success border border-pastel-green'
                ]"
              >
                <span class="w-2 h-2 rounded-full" :class="totalUnmapped > 0 ? 'bg-secondary animate-pulse' : 'bg-bps-green-success'"></span>
                <span>{{ totalUnmapped > 0 ? `${totalUnmapped.toLocaleString('id-ID')} Belum Terpetakan` : 'Antrean Bersih' }}</span>
              </span>
            </div>
          </div>

          <div v-if="loadingQueue" class="text-center py-10 bg-ice-blue/40 rounded-xl border border-border-default">
            <span class="material-symbols-outlined text-4xl text-bps-blue-primary animate-spin mb-2">progress_activity</span>
            <p class="font-sans text-xs text-slate-secondary">Memuat data antrean...</p>
          </div>

          <div v-else-if="queueError" class="text-center py-8 bg-error-container/20 rounded-xl border border-error-container/50">
            <span class="material-symbols-outlined text-4xl text-error mb-1">error</span>
            <h3 class="font-headline text-headline-sm font-bold text-dark-navy">Gagal Memuat Antrean</h3>
            <p class="font-sans text-xs text-slate-secondary mt-1">{{ queueError }}</p>
            <button @click="loadQueue(true)" class="mt-3 px-3 py-1.5 bg-bps-blue-primary text-white rounded-lg text-xs font-bold hover:bg-bps-blue-hover transition-colors">
              Coba Lagi
            </button>
          </div>

          <div v-else-if="totalUnmapped === 0" class="text-center py-10 bg-ice-blue/60 rounded-xl border border-border-default">
            <span class="material-symbols-outlined text-4xl text-bps-green-success mb-2">task_alt</span>
            <h3 class="font-headline text-headline-sm font-bold text-dark-navy">Semua Usaha Telah Memiliki Titik Koordinat</h3>
            <p class="font-sans text-xs text-slate-secondary mt-1">
              Tidak ada antrean pending. Import data baru jika ingin mencari titik lokasi usaha lainnya.
            </p>
          </div>

          <div v-else class="overflow-x-auto">
            <table class="w-full text-left border-collapse font-sans text-xs">
              <thead>
                <tr class="bg-ice-blue border-b border-border-default">
                  <th class="py-2.5 px-3 uppercase text-slate-secondary font-bold">#ID</th>
                  <th class="py-2.5 px-3 uppercase text-slate-secondary font-bold">Nama Usaha</th>
                  <th class="py-2.5 px-3 uppercase text-slate-secondary font-bold">Alamat Terdaftar</th>
                  <th class="py-2.5 px-3 uppercase text-slate-secondary font-bold text-right">Status</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-border-default">
                <tr v-for="item in queueItems.slice(0, 10)" :key="item.id || item.business_id" class="hover:bg-ice-blue/50">
                  <td class="py-2.5 px-3 font-mono text-slate-secondary">#{{ item.id || item.business_id }}</td>
                  <td class="py-2.5 px-3 font-semibold text-dark-navy">{{ item.original_name || item.name }}</td>
                  <td class="py-2.5 px-3 text-slate-secondary truncate max-w-xs">{{ item.address || item.raw_address || 'Kota Palu' }}</td>
                  <td class="py-2.5 px-3 text-right">
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-soft-orange text-secondary">
                      {{ item.location_status || 'PENDING' }}
                    </span>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>

        <!-- Live Worker Monitor Widget Banner -->
        <div class="bg-surface-white border border-border-default rounded-2xl p-5 elevation-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
          <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-bps-blue-primary/10 text-bps-blue-primary flex items-center justify-center">
              <span class="material-symbols-outlined text-xl">devices</span>
            </div>
            <div>
              <div class="flex items-center gap-2">
                <h3 class="font-headline text-headline-sm font-bold text-dark-navy">Live Worker Monitor & Remote Control</h3>
                <span
                  class="px-2 py-0.5 rounded-full text-[10px] font-bold"
                  :class="activeWorkers > 0 ? 'bg-soft-green text-bps-green-success border border-pastel-green' : 'bg-ice-blue text-slate-secondary border border-border-default'"
                >
                  {{ activeWorkers }} Worker Aktif
                </span>
              </div>
              <p class="font-sans text-xs text-slate-secondary">
                Pantau pembagian data usaha per PC/browser secara real-time dan kirim instruksi jeda/stop/cabut jarak jauh.
              </p>
            </div>
          </div>

          <router-link
            to="/worker-monitor"
            class="inline-flex items-center justify-center gap-1.5 px-4 py-2 bg-bps-blue-primary hover:bg-bps-blue-hover text-white rounded-xl font-sans text-xs font-bold transition-all shadow-xs shrink-0"
          >
            <span class="material-symbols-outlined text-sm">terminal</span>
            <span>Buka Worker Monitor Penuh</span>
            <span class="material-symbols-outlined text-sm">arrow_forward</span>
          </router-link>
        </div>

        <!-- 3-Step Setup Guide -->
        <div class="bg-surface-white border border-border-default rounded-2xl p-6 elevation-sm">
          <h3 class="font-headline text-headline-sm font-bold text-dark-navy mb-4 flex items-center gap-2">
            <span class="material-symbols-outlined text-bps-blue-primary">integration_instructions</span>
            Panduan Penggunaan In-Page Scraper v3.0
          </h3>

          <div class="grid grid-cols-1 md:grid-cols-3 gap-3.5 text-xs font-sans">
            <div class="p-4 bg-ice-blue rounded-xl border border-border-default space-y-1.5">
              <div class="w-6 h-6 rounded-full bg-bps-blue-primary text-white font-bold flex items-center justify-center text-xs mb-2">1</div>
              <p class="font-bold text-dark-navy">Pasang Extension</p>
              <p class="text-slate-secondary">Buka <code>chrome://extensions</code>, aktifkan <b>Developer Mode</b>, dan klik <b>Load Unpacked</b> pada folder extension.</p>
            </div>

            <div class="p-4 bg-ice-blue rounded-xl border border-border-default space-y-1.5">
              <div class="w-6 h-6 rounded-full bg-bps-blue-primary text-white font-bold flex items-center justify-center text-xs mb-2">2</div>
              <p class="font-bold text-dark-navy">Buka Google Maps</p>
              <p class="text-slate-secondary">Buka <code>maps.google.com</code>. Widget Scraper BPS akan muncul otomatis di pojok kanan bawah.</p>
            </div>

            <div class="p-4 bg-ice-blue rounded-xl border border-border-default space-y-1.5">
              <div class="w-6 h-6 rounded-full bg-bps-blue-primary text-white font-bold flex items-center justify-center text-xs mb-2">3</div>
              <p class="font-bold text-dark-navy">Mulai Pencarian</p>
              <p class="text-slate-secondary">Klik tombol <b>Mulai Scraping</b>. Extension akan mengetik nama usaha, mengambil koordinat presisi, dan mengirim langsung ke database.</p>
            </div>
          </div>
        </div>
      </div>

      <!-- Right Column: Widget Preview & Settings (Span 1) -->
      <div class="space-y-6">
        <div class="bg-surface-white border border-border-default rounded-2xl p-5 elevation-sm">
          <div class="flex items-center justify-between mb-3">
            <h2 class="font-headline font-bold text-dark-navy">Perangkat Terhubung</h2>
            <button class="text-xs font-bold text-bps-blue-primary" @click="loadPairings">Perbarui</button>
          </div>
          <p v-if="pairings.length === 0" class="text-xs text-slate-secondary">Belum ada extension yang terhubung.</p>
          <div v-for="pairing in pairings" :key="pairing.id" class="flex items-center justify-between border-t border-border-default py-3 first:border-0">
            <div><p class="text-xs font-bold text-dark-navy">{{ pairing.device_name }}</p><p class="text-[10px] text-slate-secondary">{{ pairing.is_connected ? 'Aktif' : 'Dicabut' }}</p></div>
            <button v-if="pairing.is_connected" class="text-xs font-bold text-error" @click="revokePairing(pairing)">Cabut</button>
          </div>
        </div>
        <!-- Widget Preview Card -->
        <div class="bg-dark-navy rounded-2xl p-5 shadow-xl text-white border border-slate-700/50 space-y-4">
          <div class="flex items-center justify-between border-b border-slate-700/60 pb-3">
            <div class="flex items-center gap-2">
              <span class="material-symbols-outlined text-pastel-blue text-lg">travel_explore</span>
              <span class="font-headline font-bold text-xs tracking-wide">In-Page Widget v3.0</span>
            </div>
            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-soft-green/20 text-pastel-green border border-pastel-green/30">
              READY
            </span>
          </div>

          <div class="space-y-2 text-xs">
            <div class="flex justify-between text-slate-400 text-[11px]">
              <span>Mode Operasi:</span>
              <span class="font-mono text-pastel-blue">SPA In-Page (Zero Reload)</span>
            </div>
            <div class="flex justify-between text-slate-400 text-[11px]">
              <span>Cleaning Query:</span>
              <span class="font-mono text-pastel-green">Active (Legal Suffixes Stripped)</span>
            </div>
            <div class="flex justify-between text-slate-400 text-[11px]">
              <span>Target Wilayah:</span>
              <span class="font-mono text-white">Kota Palu (7271)</span>
            </div>
          </div>

          <div class="pt-2 border-t border-slate-700/60">
            <a
              href="https://www.google.com/maps"
              target="_blank"
              rel="noopener noreferrer"
              class="w-full py-2.5 px-3 bg-bps-blue-primary hover:bg-bps-blue-hover text-white rounded-xl font-sans text-xs font-bold transition-all shadow-xs flex items-center justify-center gap-1.5"
            >
              <span class="material-symbols-outlined text-base">open_in_new</span>
              <span>Buka Google Maps Sekarang</span>
            </a>
          </div>
        </div>
      </div>
    </div>

    <div v-if="pairingCode" class="fixed inset-0 z-[70] flex items-center justify-center bg-dark-navy/50 p-4" @click.self="closePairing">
      <div class="w-full max-w-md rounded-2xl bg-white p-6 text-center shadow-2xl">
        <span class="material-symbols-outlined text-4xl text-bps-blue-primary">extension</span>
        <h2 class="mt-2 text-xl font-extrabold text-dark-navy">Kode Pairing Extension</h2>
        <p class="mt-2 text-sm text-slate-secondary">Masukkan kode ini di popup extension. Kode hanya berlaku 5 menit dan hanya dapat dipakai sekali.</p>
        <code class="mt-5 block rounded-xl bg-dark-navy p-4 text-2xl font-extrabold tracking-[0.22em] text-white">{{ pairingCode }}</code>
        <p class="mt-3 text-xs font-bold text-secondary">Kedaluwarsa dalam {{ countdownText }}</p>
        <button class="mt-5 w-full rounded-xl bg-bps-blue-primary py-2.5 text-sm font-bold text-white" @click="closePairing">Tutup</button>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed, ref, onMounted, onUnmounted } from 'vue';
import http from '../api/http';
import { useModal } from '../composables/useModal';
import { useToast } from '../composables/useToast';
import { downloadAuthenticatedExtension } from '../utils/authenticatedDownload';

const modal = useModal();
const toast = useToast();
const queueItems = ref<any[]>([]);
const totalUnmapped = ref(0);
const activeWorkers = ref(0);
const loadingQueue = ref(true);
const queueError = ref<string | null>(null);

// Worker Live Monitor State
const workers = ref<any[]>([]);
const loadingWorkers = ref(false);
const autoRefreshWorkers = ref(true);
const expandedWorkerId = ref<string | null>(null);
const workerBatchData = ref<{ [key: string]: { loading: boolean; items: any[] } }>({});
const sendingCommand = ref<{ [key: string]: boolean }>({});
let workerRefreshTimer: ReturnType<typeof setInterval> | null = null;

const pairings = ref<any[]>([]);
const pairingCode = ref<string | null>(null);
const pairingExpiresAt = ref<number | null>(null);
const downloadingExtension = ref(false);
const nowTick = ref(Date.now());
let countdownTimer: ReturnType<typeof setInterval> | null = null;
const countdownText = computed(() => {
  const seconds = Math.max(0, Math.ceil(((pairingExpiresAt.value ?? 0) - nowTick.value) / 1000));
  return `${Math.floor(seconds / 60)}:${String(seconds % 60).padStart(2, '0')}`;
});

async function loadQueue(isManual = false) {
  loadingQueue.value = true;
  queueError.value = null;
  try {
    const res = await http.get('/search-assistant/queue-preview');
    if (res.data?.data) {
      queueItems.value = res.data.data.items || [];
      totalUnmapped.value = res.data.data.total_unmapped_database ?? res.data.data.total_queue ?? queueItems.value.length;
      activeWorkers.value = res.data.data.active_workers ?? 0;
      if (isManual) {
        toast.info(`Antrean diperbarui (${totalUnmapped.value.toLocaleString('id-ID')} usaha belum terpetakan).`);
      }
    }
  } catch (err: any) {
    console.error('Error loading scraper queue:', err);
    queueError.value = err?.response?.data?.message || 'Gagal terhubung ke server antrean.';
    if (isManual) {
      toast.error('Gagal memperbarui antrean. Periksa koneksi atau hak akses.');
    }
  } finally {
    loadingQueue.value = false;
  }
}

async function loadWorkers(isManual = false) {
  if (loadingWorkers.value) return;
  loadingWorkers.value = true;
  try {
    const res = await http.get('/search-assistant/workers');
    if (res.data?.data) {
      workers.value = res.data.data || [];
      activeWorkers.value = workers.value.length;
      if (isManual) {
        toast.info(`Status worker diperbarui (${workers.value.length} worker aktif).`);
      }

      // If an expanded worker is still active, refresh their batch data too
      if (expandedWorkerId.value && workers.value.some(w => w.worker_id === expandedWorkerId.value)) {
        loadWorkerBatch(expandedWorkerId.value, false);
      }
    }
  } catch (err: any) {
    console.error('Error loading workers:', err);
    if (isManual) {
      toast.error('Gagal memuat status worker.');
    }
  } finally {
    loadingWorkers.value = false;
  }
}

async function toggleWorkerBatch(workerId: string) {
  if (expandedWorkerId.value === workerId) {
    expandedWorkerId.value = null;
  } else {
    expandedWorkerId.value = workerId;
    await loadWorkerBatch(workerId, true);
  }
}

async function loadWorkerBatch(workerId: string, showLoading = true) {
  if (!workerBatchData.value[workerId]) {
    workerBatchData.value[workerId] = { loading: false, items: [] };
  }

  if (showLoading) {
    workerBatchData.value[workerId].loading = true;
  }

  try {
    const res = await http.get(`/search-assistant/workers/${encodeURIComponent(workerId)}/batch?limit=100`);
    if (res.data?.data) {
      workerBatchData.value[workerId] = {
        loading: false,
        items: res.data.data.items || [],
      };
    }
  } catch (err) {
    console.error('Error loading worker batch:', err);
    workerBatchData.value[workerId].loading = false;
  }
}

async function executeWorkerCommand(workerId: string, command: 'pause' | 'resume' | 'stop' | 'cut') {
  const modalConfigs: Record<string, { title: string; message: string; type: 'primary' | 'danger' | 'warning' | 'success'; icon: string; confirmText: string }> = {
    pause: {
      title: 'Jeda Scraping Worker',
      message: `Kirim perintah JEDA (Pause) ke ${workerId}? Browser operator akan menjeda pengetikan pencarian sementara.`,
      type: 'warning',
      icon: 'pause_circle',
      confirmText: 'Ya, Jeda Worker',
    },
    resume: {
      title: 'Lanjutkan Scraping Worker',
      message: `Kirim perintah LANJUT (Resume) ke ${workerId}? Browser operator akan melanjutkan proses scraping.`,
      type: 'success',
      icon: 'play_circle',
      confirmText: 'Ya, Lanjutkan',
    },
    stop: {
      title: 'Hentikan Scraping Worker',
      message: `Kirim perintah STOP ke ${workerId}? Proses scraping pada browser operator akan dihentikan.`,
      type: 'warning',
      icon: 'stop_circle',
      confirmText: 'Ya, Hentikan',
    },
    cut: {
      title: 'Cabut Lock Antrean Worker',
      message: `Yakin ingin mencabut seluruh lock antrean dari ${workerId}? Semua data usaha yang terkunci akan langsung dilepas ke pool umum agar segera bisa discraping oleh PC/worker lain.`,
      type: 'danger',
      icon: 'content_cut',
      confirmText: 'Ya, Cabut Lock',
    },
  };

  const config = modalConfigs[command];
  if (!config) return;

  const confirmed = await modal.confirm({
    title: config.title,
    message: config.message,
    type: config.type,
    icon: config.icon,
    confirmText: config.confirmText,
    cancelText: 'Batal',
  });

  if (!confirmed) {
    return;
  }

  sendingCommand.value[workerId] = true;
  try {
    const res = await http.post(`/search-assistant/workers/${encodeURIComponent(workerId)}/command`, {
      command,
    });
    if (res.data?.success) {
      toast.success(res.data.message || `Perintah '${command}' berhasil dikirim.`);
      await loadWorkers(false);
      await loadQueue(false);
    }
  } catch (err: any) {
    console.error('Error sending worker command:', err);
    toast.error(err?.response?.data?.message || `Gagal mengirim perintah '${command}'.`);
  } finally {
    sendingCommand.value[workerId] = false;
  }
}

function formatTimeAgo(isoString: string): string {
  if (!isoString) return '-';
  try {
    const date = new Date(isoString);
    const diffSec = Math.floor((Date.now() - date.getTime()) / 1000);
    if (diffSec < 60) return `${diffSec} dtk lalu`;
    const diffMin = Math.floor(diffSec / 60);
    if (diffMin < 60) return `${diffMin} mnt lalu`;
    const diffHours = Math.floor(diffMin / 60);
    return `${diffHours} jam lalu`;
  } catch {
    return '-';
  }
}

async function loadPairings() {
  const response = await http.get('/search-assistant/pairings');
  pairings.value = response.data?.data ?? [];
}

async function createPairing() {
  const response = await http.post('/search-assistant/pairings', { device_name: 'Chrome Browser' });
  pairingCode.value = response.data.data.code;
  pairingExpiresAt.value = new Date(response.data.data.expires_at).getTime();
  nowTick.value = Date.now();
  if (countdownTimer) clearInterval(countdownTimer);
  countdownTimer = setInterval(() => {
    nowTick.value = Date.now();
    if ((pairingExpiresAt.value ?? 0) <= nowTick.value) closePairing();
  }, 1000);
}

function closePairing() {
  pairingCode.value = null;
  pairingExpiresAt.value = null;
  if (countdownTimer) clearInterval(countdownTimer);
  countdownTimer = null;
  loadPairings();
}

async function revokePairing(pairing: any) {
  const confirmed = await modal.confirm({
    title: 'Cabut Akses Perangkat',
    message: `Yakin ingin mencabut akses pairing untuk perangkat "${pairing.device_name}"? Ekstensi pada perangkat ini tidak akan dapat mengakses API antrean lagi.`,
    type: 'danger',
    icon: 'link_off',
    confirmText: 'Cabut Akses',
    cancelText: 'Batal',
  });

  if (!confirmed) return;

  await http.delete(`/search-assistant/pairings/${pairing.id}`);
  toast.success('Akses extension pada perangkat telah dicabut.');
  await loadPairings();
}

async function downloadExtension() {
  if (downloadingExtension.value) return;

  downloadingExtension.value = true;
  try {
    await downloadAuthenticatedExtension(http);
    toast.success('Chrome Extension berhasil diunduh.');
  } catch (error) {
    console.error('Extension download failed:', error);
    toast.error('Extension gagal diunduh. Silakan login ulang dan coba kembali.');
  } finally {
    downloadingExtension.value = false;
  }
}

onMounted(() => {
  loadQueue(false);
  loadWorkers(false);
  loadPairings();

  // Auto-refresh workers every 6 seconds if enabled
  workerRefreshTimer = setInterval(() => {
    if (autoRefreshWorkers.value) {
      loadWorkers(false);
    }
  }, 6000);
});

onUnmounted(() => {
  if (countdownTimer) clearInterval(countdownTimer);
  if (workerRefreshTimer) clearInterval(workerRefreshTimer);
});
</script>
