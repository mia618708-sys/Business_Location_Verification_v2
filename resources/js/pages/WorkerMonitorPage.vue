<template>
  <div class="space-y-6 pb-12">
    <!-- Header Page Section -->
    <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-4 bg-surface-white border border-border-default rounded-2xl p-5 sm:p-6 elevation-sm">
      <div class="flex items-center gap-3.5">
        <div class="w-11 h-11 rounded-2xl bg-bps-blue-primary/10 text-bps-blue-primary flex items-center justify-center shrink-0">
          <span class="material-symbols-outlined text-2xl">devices</span>
        </div>
        <div>
          <h1 class="font-headline text-headline-md sm:text-headline-lg font-extrabold text-dark-navy tracking-tight">
            Live Worker Monitor & Remote Control
          </h1>
          <p class="font-sans text-xs text-slate-secondary">
            Pantau pembagian batch data usaha per browser/PC secara real-time dan kendalikan proses scraping dari jarak jauh.
          </p>
        </div>
      </div>

      <!-- Action Toolbar (Single unified row) -->
      <div class="flex items-center gap-2.5 shrink-0 flex-wrap sm:flex-nowrap">
        <!-- Auto-Refresh Toggle -->
        <label class="inline-flex items-center gap-2 px-3 py-2 bg-ice-blue hover:bg-slate-100 border border-border-default rounded-xl cursor-pointer text-xs font-bold text-dark-navy select-none transition-colors">
          <input
            type="checkbox"
            v-model="autoRefreshWorkers"
            class="rounded border-border-default text-bps-blue-primary focus:ring-bps-blue-primary w-4 h-4 cursor-pointer"
          />
          <span class="whitespace-nowrap">Auto-refresh (6s)</span>
        </label>

        <!-- Manual Refresh Button -->
        <button
          @click="loadWorkers(true)"
          :disabled="loadingWorkers"
          class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-surface-white border border-border-default rounded-xl text-dark-navy font-sans text-xs font-bold hover:bg-ice-blue transition-all disabled:opacity-50 shadow-xs whitespace-nowrap"
        >
          <span class="material-symbols-outlined text-base" :class="{ 'animate-spin': loadingWorkers }">refresh</span>
          <span>Perbarui</span>
        </button>

        <!-- Link to Scraper Assistant -->
        <router-link
          to="/scraper-assistant"
          class="inline-flex items-center gap-1.5 px-4 py-2 bg-bps-blue-primary hover:bg-bps-blue-hover text-white rounded-xl font-sans text-xs font-bold transition-all shadow-xs whitespace-nowrap"
        >
          <span class="material-symbols-outlined text-base">travel_explore</span>
          <span>Scraper Bridge</span>
        </router-link>
      </div>
    </div>

    <!-- Summary KPI Bento Grid -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
      <!-- Total Active Workers -->
      <div class="bg-surface-white border border-border-default rounded-2xl p-5 elevation-sm flex items-center gap-4">
        <div class="w-12 h-12 rounded-2xl bg-soft-green/50 text-bps-green-success flex items-center justify-center">
          <span class="material-symbols-outlined text-2xl">terminal</span>
        </div>
        <div>
          <p class="font-sans text-xs font-bold text-slate-secondary uppercase tracking-wider">Worker Aktif</p>
          <div class="flex items-center gap-2 mt-0.5">
            <h3 class="font-headline text-2xl font-black text-dark-navy">{{ workers.length }}</h3>
            <span v-if="workers.length > 0" class="flex h-2.5 w-2.5 relative">
              <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-bps-green-success opacity-75"></span>
              <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-bps-green-success"></span>
            </span>
          </div>
        </div>
      </div>

      <!-- Total Locked Data -->
      <div class="bg-surface-white border border-border-default rounded-2xl p-5 elevation-sm flex items-center gap-4">
        <div class="w-12 h-12 rounded-2xl bg-soft-blue text-bps-blue-primary flex items-center justify-center">
          <span class="material-symbols-outlined text-2xl">lock</span>
        </div>
        <div>
          <p class="font-sans text-xs font-bold text-slate-secondary uppercase tracking-wider">Total Data Terkunci</p>
          <div class="flex items-center gap-2 mt-0.5">
            <h3 class="font-headline text-2xl font-black text-dark-navy">{{ totalLockedData.toLocaleString('id-ID') }}</h3>
            <span class="text-xs text-slate-secondary font-medium">usaha</span>
          </div>
        </div>
      </div>

      <!-- Heartbeat window -->
      <div class="bg-surface-white border border-border-default rounded-2xl p-5 elevation-sm flex items-center gap-4">
        <div class="w-12 h-12 rounded-2xl bg-soft-orange text-secondary flex items-center justify-center">
          <span class="material-symbols-outlined text-2xl">hourglass_top</span>
        </div>
        <div>
          <p class="font-sans text-xs font-bold text-slate-secondary uppercase tracking-wider">Batas Status Online</p>
          <div class="flex items-center gap-2 mt-0.5">
            <h3 class="font-headline text-2xl font-black text-dark-navy">35</h3>
            <span class="text-xs text-slate-secondary font-medium">detik tanpa heartbeat</span>
          </div>
        </div>
      </div>
    </div>

    <!-- Loading State -->
    <div v-if="loadingWorkers && workers.length === 0" class="bg-surface-white border border-border-default rounded-2xl p-12 text-center elevation-sm">
      <span class="material-symbols-outlined text-4xl text-bps-blue-primary animate-spin mb-2">progress_activity</span>
      <h3 class="font-headline text-base font-bold text-dark-navy">Memeriksa Status Seluruh Worker...</h3>
      <p class="font-sans text-xs text-slate-secondary mt-1">Mengambil informasi klaim antrean dan status kunci database.</p>
    </div>

    <!-- Empty State -->
    <div v-else-if="workers.length === 0" class="bg-surface-white border border-border-default rounded-2xl p-12 text-center elevation-sm space-y-3">
      <div class="w-16 h-16 rounded-2xl bg-ice-blue text-slate-secondary mx-auto flex items-center justify-center">
        <span class="material-symbols-outlined text-3xl">desktop_access_disabled</span>
      </div>
      <h3 class="font-headline text-headline-sm font-bold text-dark-navy">Tidak Ada Worker yang Sedang Aktif</h3>
      <p class="font-sans text-xs text-slate-secondary max-w-md mx-auto">
        Server tidak menerima heartbeat worker dalam 35 detik terakhir. Buka Google Maps di browser operator dengan extension terhubung dan klik <b>Mulai Scraping</b> untuk memulai.
      </p>
      <div class="pt-2">
        <router-link
          to="/scraper-assistant"
          class="inline-flex items-center gap-1.5 px-4 py-2 bg-bps-blue-primary hover:bg-bps-blue-hover text-white rounded-xl font-sans text-xs font-bold transition-all shadow-xs"
        >
          <span class="material-symbols-outlined text-sm">download</span>
          <span>Unduh Extension / Pasang Pairing</span>
        </router-link>
      </div>
    </div>

    <!-- Worker Cards List (Large & Spacious) -->
    <div v-else class="space-y-6">
      <div
        v-for="worker in workers"
        :key="worker.worker_id"
        class="bg-surface-white border border-border-default rounded-2xl p-6 elevation-sm space-y-5 hover:border-bps-blue-primary/50 transition-all"
      >
        <!-- Worker Header & Controls -->
        <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-4 pb-4 border-b border-border-default">
          <!-- Worker Identity & Badges -->
          <div class="space-y-2">
            <div class="flex items-center gap-2.5 flex-wrap">
              <div class="flex items-center gap-1.5 bg-dark-navy text-white px-3 py-1.5 rounded-xl font-mono text-xs font-bold shadow-xs">
                <span class="material-symbols-outlined text-sm text-pastel-green">terminal</span>
                <span>{{ worker.worker_id }}</span>
                <button
                  @click="copyWorkerId(worker.worker_id)"
                  title="Salin Worker ID"
                  class="ml-1 text-slate-400 hover:text-white transition-colors"
                >
                  <span class="material-symbols-outlined text-xs">content_copy</span>
                </button>
              </div>

              <!-- Live Worker State Badge -->
              <span
                class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold border"
                :class="{
                  'bg-sky-50 text-sky-700 border-sky-200': worker.worker_state === 'ready',
                  'bg-emerald-50 text-emerald-700 border-emerald-200': worker.worker_state === 'running',
                  'bg-amber-50 text-amber-700 border-amber-200': worker.worker_state === 'paused',
                  'bg-rose-50 text-rose-700 border-rose-200': worker.worker_state === 'stopped',
                  'bg-slate-100 text-slate-500 border-slate-200': !['ready','running','paused','stopped'].includes(worker.worker_state),
                }"
              >
                <span
                  class="w-2 h-2 rounded-full"
                  :class="{
                    'bg-sky-500 animate-pulse': worker.worker_state === 'ready',
                    'bg-emerald-500 animate-pulse': worker.worker_state === 'running',
                    'bg-amber-500': worker.worker_state === 'paused',
                    'bg-rose-500': worker.worker_state === 'stopped',
                    'bg-slate-400': !['ready','running','paused','stopped'].includes(worker.worker_state),
                  }"
                ></span>
                <span class="uppercase tracking-wide">
                  {{
                    worker.worker_state === 'ready' ? '● READY' :
                    worker.worker_state === 'running' ? '● RUNNING' :
                    worker.worker_state === 'paused' ? '⏸ PAUSED' :
                    worker.worker_state === 'stopped' ? '⏹ STOPPED' :
                    '● STANDBY'
                  }}
                </span>
              </span>

              <!-- Batch Count Badge -->
              <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-soft-green text-bps-green-success border border-pastel-green">
                <span class="w-2 h-2 rounded-full bg-bps-green-success animate-pulse"></span>
                <span>{{ worker.batch_size.toLocaleString('id-ID') }} Data Terkunci</span>
              </span>

              <!-- Pending Remote Command Badge -->
              <span
                v-if="worker.pending_command"
                class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-soft-orange text-secondary border border-pastel-orange uppercase animate-pulse"
              >
                <span class="material-symbols-outlined text-xs">send</span>
                <span>Instruksi Pending: {{ worker.pending_command }}</span>
              </span>
            </div>

            <div class="flex items-center gap-2 text-xs font-sans text-dark-navy flex-wrap">
              <span class="inline-flex items-center gap-1 rounded-lg bg-ice-blue px-2.5 py-1 font-bold">
                <span class="material-symbols-outlined text-sm text-bps-blue-primary">person</span>
                {{ worker.operator_name || 'Operator tidak dikenali' }}
              </span>
              <span v-if="worker.operator_email" class="text-slate-secondary">{{ worker.operator_email }}</span>
              <span class="text-slate-300">•</span>
              <span class="inline-flex items-center gap-1 text-slate-secondary">
                <span class="material-symbols-outlined text-sm">computer</span>
                {{ worker.device_name || 'Perangkat tidak dikenali' }}
              </span>
            </div>

            <!-- Meta Timing Details -->
            <div class="flex items-center gap-4 text-xs text-slate-secondary font-sans flex-wrap">
              <span class="flex items-center gap-1">
                <span class="material-symbols-outlined text-sm text-bps-green-success">sensors</span>
                <span>Heartbeat terakhir: <b>{{ formatTimeAgo(worker.heartbeat_at) }}</b></span>
              </span>
              <span>•</span>
              <span class="flex items-center gap-1">
                <span class="material-symbols-outlined text-sm text-bps-blue-primary">schedule</span>
                <span>Mulai/Klaim awal: <b>{{ formatTimeAgo(worker.locked_at) }}</b></span>
              </span>
            </div>
          </div>

          <!-- Remote Action Buttons -->
          <div class="flex items-center gap-2 flex-wrap">
            <!-- Pause Button: disabled when already paused or worker stopped -->
            <button
              @click="executeWorkerCommand(worker.worker_id, 'pause')"
              :disabled="sendingCommand[worker.worker_id] || worker.worker_state === 'ready' || worker.worker_state === 'paused' || worker.worker_state === 'stopped'"
              class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold transition-all shadow-xs"
              :class="worker.worker_state === 'ready' || worker.worker_state === 'paused' || worker.worker_state === 'stopped'
                ? 'bg-slate-100 text-slate-400 border border-slate-200 cursor-not-allowed opacity-50'
                : 'bg-soft-orange hover:bg-pastel-orange text-secondary border border-pastel-orange'"
              title="Jeda sementara proses pengetikan di browser operator"
            >
              <span class="material-symbols-outlined text-base">pause</span>
              <span>Jeda (Pause)</span>
            </button>

            <!-- Resume Button: disabled when already running or worker stopped -->
            <button
              @click="executeWorkerCommand(worker.worker_id, 'resume')"
              :disabled="sendingCommand[worker.worker_id] || worker.worker_state === 'ready' || worker.worker_state === 'running' || worker.worker_state === 'stopped' || worker.worker_state === 'unknown'"
              class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold transition-all shadow-xs"
              :class="worker.worker_state === 'ready' || worker.worker_state === 'running' || worker.worker_state === 'stopped' || worker.worker_state === 'unknown'
                ? 'bg-slate-100 text-slate-400 border border-slate-200 cursor-not-allowed opacity-50'
                : 'bg-soft-green hover:bg-pastel-green text-bps-green-success border border-pastel-green'"
              title="Lanjutkan proses scraping di browser operator"
            >
              <span class="material-symbols-outlined text-base">play_arrow</span>
              <span>Lanjut (Resume)</span>
            </button>

            <!-- Stop Button: always available when worker is running/paused -->
            <button
              @click="executeWorkerCommand(worker.worker_id, 'stop')"
              :disabled="sendingCommand[worker.worker_id] || worker.worker_state === 'stopped'"
              class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold transition-all shadow-xs"
              :class="worker.worker_state === 'stopped'
                ? 'bg-slate-100 text-slate-400 border border-slate-200 cursor-not-allowed opacity-50'
                : 'bg-ice-blue hover:bg-pastel-blue/30 text-dark-navy border border-border-default'"
              title="Hentikan scraping di worker ini (lock database tetap tersimpan)"
            >
              <span class="material-symbols-outlined text-base">stop</span>
              <span>Hentikan (Stop)</span>
            </button>

            <!-- Cut Button: always available -->
            <button
              @click="executeWorkerCommand(worker.worker_id, 'cut')"
              :disabled="sendingCommand[worker.worker_id]"
              class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-error-container/20 hover:bg-error-container/40 text-error border border-error-container/50 rounded-xl text-xs font-bold transition-all disabled:opacity-50 shadow-xs"
              title="Cabut scraping dan langsung hapus seluruh lock di database agar bisa dikerjakan PC lain"
            >
              <span class="material-symbols-outlined text-base">content_cut</span>
              <span>Cabut Lock (Cut)</span>
            </button>
          </div>
        </div>

        <!-- Embedded Interactive Batch Explorer -->
        <div class="space-y-3">
          <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
            <div class="flex items-center gap-2">
              <span class="material-symbols-outlined text-bps-blue-primary text-lg">list_alt</span>
              <h3 class="font-headline text-xs font-bold text-dark-navy uppercase tracking-wider">
                Daftar Usaha yang Sedang Dikerjakan Worker Ini ({{ filteredWorkerItems(worker.worker_id).length }} dari {{ worker.batch_size }} total)
              </h3>
            </div>

            <div class="flex items-center gap-2">
              <!-- Search inside this worker's batch -->
              <div class="relative">
                <input
                  type="text"
                  v-model="batchSearchQuery[worker.worker_id]"
                  placeholder="Cari nama usaha / ID..."
                  class="w-56 pl-7 pr-3 py-1.5 text-xs bg-ice-blue/60 border border-border-default rounded-lg text-dark-navy placeholder-slate-400 focus:bg-white focus:outline-none focus:ring-1 focus:ring-bps-blue-primary"
                />
                <span class="material-symbols-outlined absolute left-2 top-2 text-xs text-slate-400">search</span>
              </div>

              <!-- Reload Batch Button -->
              <button
                @click="loadWorkerBatch(worker.worker_id, true)"
                :disabled="workerBatchData[worker.worker_id]?.loading"
                class="px-2.5 py-1.5 bg-ice-blue hover:bg-pastel-blue/20 border border-border-default rounded-lg text-[11px] font-bold text-bps-blue-primary transition-colors flex items-center gap-1 disabled:opacity-50"
              >
                <span class="material-symbols-outlined text-xs" :class="{ 'animate-spin': workerBatchData[worker.worker_id]?.loading }">sync</span>
                <span>Segarkan</span>
              </button>
            </div>
          </div>

          <!-- Batch Loading State -->
          <div v-if="workerBatchData[worker.worker_id]?.loading && !workerBatchData[worker.worker_id]?.items?.length" class="text-center py-8 bg-ice-blue/30 rounded-xl border border-border-default">
            <span class="material-symbols-outlined text-2xl text-bps-blue-primary animate-spin mb-1">progress_activity</span>
            <p class="font-sans text-xs text-slate-secondary">Memuat daftar usaha antrean worker...</p>
          </div>

          <!-- Batch Empty / Error State -->
          <div v-else-if="!workerBatchData[worker.worker_id]?.items?.length" class="text-center py-6 bg-ice-blue/30 rounded-xl border border-border-default text-xs text-slate-secondary">
            Belum ada detail data yang dimuat. Klik tombol <b>Segarkan</b> untuk mengambil daftar usaha.
          </div>

          <!-- Batch Table (Scrollable with max height) -->
          <div v-else class="overflow-x-auto max-h-80 overflow-y-auto border border-border-default rounded-xl elevation-xs">
            <table class="w-full text-left border-collapse font-sans text-xs">
              <thead class="sticky top-0 bg-ice-blue border-b border-border-default z-10">
                <tr>
                  <th class="py-2.5 px-3.5 uppercase text-slate-secondary font-bold text-[10px] w-16 whitespace-nowrap">#ID</th>
                  <th class="py-2.5 px-3.5 uppercase text-slate-secondary font-bold text-[10px] whitespace-nowrap">Nama Usaha Terdaftar</th>
                  <th class="py-2.5 px-3.5 uppercase text-slate-secondary font-bold text-[10px] whitespace-nowrap">Alamat Terdaftar</th>
                  <th class="py-2.5 px-3.5 uppercase text-slate-secondary font-bold text-[10px] text-center w-32 whitespace-nowrap">Percobaan Gagal</th>
                  <th class="py-2.5 px-3.5 uppercase text-slate-secondary font-bold text-[10px] text-right w-28 whitespace-nowrap">Status Antrean</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-border-default bg-surface-white">
                <tr
                  v-for="biz in filteredWorkerItems(worker.worker_id)"
                  :key="biz.id"
                  class="hover:bg-ice-blue/40 transition-colors"
                >
                  <td class="py-2.5 px-3.5 font-mono text-slate-secondary font-bold">#{{ biz.id }}</td>
                  <td class="py-2.5 px-3.5">
                    <span class="font-bold text-dark-navy block">{{ biz.name }}</span>
                    <span v-if="biz.sls_code" class="text-[10px] text-slate-secondary font-mono">SLS: {{ biz.sls_code }}</span>
                  </td>
                  <td class="py-2.5 px-3.5 text-slate-secondary truncate max-w-sm">{{ biz.address || 'Kota Palu' }}</td>
                  <td class="py-2.5 px-3.5 text-center whitespace-nowrap">
                    <span
                      v-if="biz.no_coord_attempts > 0"
                      class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-50 text-amber-700 border border-amber-200"
                    >
                      ⚠️ {{ biz.no_coord_attempts }}x Gagal
                    </span>
                    <span
                      v-else
                      class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-medium bg-slate-100 text-slate-500 border border-slate-200"
                    >
                      0x (Baru)
                    </span>
                  </td>
                  <td class="py-2.5 px-3.5 text-right whitespace-nowrap">
                    <span
                      class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold"
                      :class="[
                        biz.location_status === 'FOUND' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' :
                        biz.location_status === 'NOT_FOUND' ? 'bg-rose-50 text-rose-700 border border-rose-200' :
                        'bg-amber-50 text-amber-700 border border-amber-200'
                      ]"
                    >
                      {{ biz.location_status || 'PENDING' }}
                    </span>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed, ref, reactive, onMounted, onUnmounted } from 'vue';
import http from '../api/http';
import { useModal } from '../composables/useModal';
import { useToast } from '../composables/useToast';

const modal = useModal();
const toast = useToast();

interface WorkerMonitorItem {
  worker_id: string;
  batch_size: number;
  locked_at: string;
  heartbeat_at: string;
  heartbeat_expires_in_seconds: number;
  pending_command: string | null;
  worker_state: 'ready' | 'running' | 'paused' | 'stopped' | 'unknown';
  operator_name: string | null;
  operator_email: string | null;
  device_id: string | null;
  device_name: string | null;
}

const workers = ref<WorkerMonitorItem[]>([]);
const loadingWorkers = ref(true);
const autoRefreshWorkers = ref(true);
const workerBatchData = ref<{ [key: string]: { loading: boolean; items: any[] } }>({});
const batchSearchQuery = reactive<{ [key: string]: string }>({});
const sendingCommand = ref<{ [key: string]: boolean }>({});
let autoRefreshTimer: ReturnType<typeof setInterval> | null = null;

const totalLockedData = computed(() => {
  return workers.value.reduce((acc, w) => acc + (w.batch_size || 0), 0);
});

function filteredWorkerItems(workerId: string) {
  const items = workerBatchData.value[workerId]?.items || [];
  const q = (batchSearchQuery[workerId] || '').trim().toLowerCase();
  if (!q) return items;
  return items.filter(item => {
    return String(item.id).includes(q) ||
      (item.name && item.name.toLowerCase().includes(q)) ||
      (item.address && item.address.toLowerCase().includes(q)) ||
      (item.sls_code && item.sls_code.toLowerCase().includes(q));
  });
}

async function loadWorkers(isManual = false) {
  loadingWorkers.value = true;
  try {
    const res = await http.get('/search-assistant/workers');
    if (res.data?.data) {
      workers.value = res.data.data || [];
      if (isManual) {
        toast.info(`Status worker diperbarui (${workers.value.length} worker aktif).`);
      }

      // Automatically load batch details for all active workers
      for (const w of workers.value) {
        loadWorkerBatch(w.worker_id, false);
      }
    }
  } catch (err: any) {
    console.error('Error loading workers:', err);
    if (isManual) {
      toast.error('Gagal memuat daftar worker.');
    }
  } finally {
    loadingWorkers.value = false;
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
    const res = await http.get(`/search-assistant/workers/${encodeURIComponent(workerId)}/batch?limit=250`);
    if (res.data?.data) {
      workerBatchData.value[workerId] = {
        loading: false,
        items: res.data.data.items || [],
      };
    }
  } catch (err) {
    console.error(`Error loading batch for worker ${workerId}:`, err);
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

  if (!confirmed) return;

  sendingCommand.value[workerId] = true;
  try {
    const res = await http.post(`/search-assistant/workers/${encodeURIComponent(workerId)}/command`, {
      command,
    });
    if (res.data?.success) {
      toast.success(res.data.message || `Perintah '${command}' berhasil dikirim.`);
      await loadWorkers(false);
    }
  } catch (err: any) {
    console.error('Error sending worker command:', err);
    toast.error(err?.response?.data?.message || `Gagal mengirim perintah '${command}'.`);
  } finally {
    sendingCommand.value[workerId] = false;
  }
}

function copyWorkerId(workerId: string) {
  navigator.clipboard.writeText(workerId);
  toast.info(`Worker ID "${workerId}" disalin ke clipboard.`);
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

onMounted(() => {
  loadWorkers(false);

  autoRefreshTimer = setInterval(() => {
    if (autoRefreshWorkers.value) {
      loadWorkers(false);
    }
  }, 6000);
});

onUnmounted(() => {
  if (autoRefreshTimer) clearInterval(autoRefreshTimer);
});
</script>
