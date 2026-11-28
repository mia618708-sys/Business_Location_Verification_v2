<template>
  <div class="space-y-6 max-w-6xl mx-auto">
    <!-- Page Header -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
      <div>
        <h1 class="font-headline text-headline-lg font-extrabold text-dark-navy tracking-tight">Import Data Usaha</h1>
        <p class="text-slate-secondary font-sans text-body-regular mt-0.5">
          Unggah CSV hasil ekspor SQL Lab terbaru atau file Excel lama untuk menambahkan batch data usaha Kota Palu.
        </p>
      </div>
      <div>
        <button
          @click="downloadSampleTemplate"
          class="inline-flex items-center gap-2 bg-surface-white border border-border-default text-bps-blue-primary font-sans text-body-semibold px-4 py-2 rounded-xl hover:bg-ice-blue transition-colors elevation-sm"
        >
          <span class="material-symbols-outlined text-lg">download</span>
          <span>Unduh Template CSV</span>
        </button>
      </div>
    </div>

    <!-- Bento Grid Layout -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
      <!-- Left Column: Upload Dropzone & Analysis (Span 2) -->
      <div class="lg:col-span-2 space-y-6">
        <!-- Dropzone Card -->
        <div class="bg-surface-white rounded-2xl border border-border-default elevation-sm p-6 relative overflow-hidden">
          <div
            @dragover.prevent="isDragging = true"
            @dragleave.prevent="isDragging = false"
            @drop.prevent="handleFileDrop"
            class="border-2 border-dashed rounded-xl p-10 flex flex-col items-center justify-center text-center transition-all cursor-pointer"
            :class="[
              isDragging
                ? 'border-bps-blue-primary bg-ice-blue scale-[0.99]'
                : 'border-pastel-blue bg-main-background hover:border-bps-blue-primary hover:bg-ice-blue/60'
            ]"
          >
            <div class="w-16 h-16 rounded-2xl bg-soft-blue flex items-center justify-center mb-4 shadow-xs text-bps-blue-primary">
              <span class="material-symbols-outlined text-4xl">cloud_upload</span>
            </div>
            <h3 class="font-headline text-headline-md font-bold text-dark-navy mb-1.5">
              Tarik &amp; Lepas File Excel / CSV Di Sini
            </h3>
            <p class="text-slate-secondary font-sans text-xs max-w-md mx-auto mb-6">
              Mendukung format .csv, .xlsx, dan .xls. Untuk format terbaru, gunakan header <code>assignment_id</code>, <code>sls</code>, <code>nama_usaha</code>, <code>idsbr</code>, dan <code>status_keberadaan</code>.
            </p>

            <label class="bg-bps-blue-primary hover:bg-bps-blue-hover text-white font-sans text-body-semibold px-6 py-2.5 rounded-xl cursor-pointer transition-all shadow-xs inline-flex items-center gap-2">
              <span class="material-symbols-outlined text-lg">folder_open</span>
              <span>{{ uploading ? 'Memproses...' : 'Pilih File dari Komputer' }}</span>
              <input
                type="file"
                accept=".csv, application/vnd.openxmlformats-officedocument.spreadsheetml.sheet, application/vnd.ms-excel"
                class="sr-only"
                @change="handleFileInput"
                :disabled="uploading"
              />
            </label>

            <!-- Upload / Ingesting Progress State -->
            <div v-if="uploading" class="w-full max-w-md mt-6 pt-4 border-t border-border-default">
              <div class="flex justify-between text-xs font-bold text-slate-body mb-2">
                <span>Mengunggah {{ selectedFileName }}</span>
                <span class="font-mono text-bps-blue-primary">{{ uploadProgress }}%</span>
              </div>
              <div class="w-full bg-surface-variant rounded-full h-2 overflow-hidden">
                <div class="bg-bps-blue-primary h-full rounded-full transition-all duration-300" :style="{ width: uploadProgress + '%' }"></div>
              </div>
            </div>
          </div>
        </div>

        <!-- Commit Batch Settings -->
        <div class="rounded-2xl border border-border-default bg-surface-white p-5 elevation-sm">
          <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div>
              <h3 class="flex items-center gap-2 font-headline text-headline-sm font-bold text-dark-navy">
                <span class="material-symbols-outlined text-bps-blue-primary">tune</span>
                Pengaturan Kecepatan Commit
              </h3>
              <p class="mt-1 text-xs text-slate-secondary">
                Tentukan jumlah data yang diproses dalam setiap request. Nilai akan kembali ke 200 saat halaman dimuat ulang.
              </p>
            </div>
            <label class="flex min-w-[150px] flex-col gap-1 text-xs font-bold text-slate-body">
              Baris per request
              <input
                v-model.number="commitChunkSize"
                type="number"
                min="200"
                max="5000"
                step="100"
                :disabled="committingImportId !== null"
                @blur="normalizeCommitChunkSize"
                class="w-full rounded-xl border border-border-default bg-main-background px-3 py-2 font-mono text-sm text-dark-navy outline-none transition focus:border-bps-blue-primary focus:ring-2 focus:ring-soft-blue disabled:cursor-not-allowed disabled:opacity-60"
              />
            </label>
          </div>
          <div class="mt-4 flex flex-wrap gap-2" aria-label="Pilihan cepat ukuran commit">
            <button
              v-for="size in commitChunkPresets"
              :key="size"
              type="button"
              :disabled="committingImportId !== null"
              @click="commitChunkSize = size"
              class="rounded-lg border px-3 py-1.5 text-xs font-bold transition disabled:cursor-not-allowed disabled:opacity-50"
              :class="commitChunkSize === size
                ? 'border-bps-blue-primary bg-bps-blue-primary text-white'
                : 'border-border-default bg-main-background text-slate-body hover:border-bps-blue-primary hover:text-bps-blue-primary'"
            >
              {{ size.toLocaleString('id-ID') }}
            </button>
          </div>
          <p
            v-if="commitChunkSize >= 1000"
            class="mt-4 flex items-start gap-2 rounded-xl border border-soft-orange bg-soft-orange/40 px-3 py-2 text-xs text-slate-body"
          >
            <span class="material-symbols-outlined text-base text-bps-orange-secondary">warning</span>
            <span><strong>Risiko timeout meningkat.</strong> Jika proses berhenti, pilih ukuran lebih kecil lalu klik Lanjutkan Commit.</span>
          </p>
        </div>

        <!-- Import History Table -->
        <div class="bg-surface-white border border-border-default rounded-2xl overflow-hidden elevation-sm">
          <div class="px-6 py-4 border-b border-border-default flex justify-between items-center bg-surface-white">
            <h3 class="font-headline text-headline-sm font-bold text-dark-navy flex items-center gap-2">
              <span class="material-symbols-outlined text-slate-secondary">history</span>
              Riwayat Batch Import
            </h3>
            <button @click="loadImportHistory" class="p-1 text-slate-secondary hover:text-bps-blue-primary">
              <span class="material-symbols-outlined text-lg">refresh</span>
            </button>
          </div>

          <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
              <thead>
                <tr class="bg-ice-blue border-b border-border-default">
                  <th class="px-5 py-3 font-sans text-label-meta text-slate-secondary uppercase tracking-wider">File / Batch</th>
                  <th class="px-5 py-3 font-sans text-label-meta text-slate-secondary uppercase tracking-wider">Total Baris</th>
                  <th class="px-5 py-3 font-sans text-label-meta text-slate-secondary uppercase tracking-wider">Valid</th>
                  <th class="px-5 py-3 font-sans text-label-meta text-slate-secondary uppercase tracking-wider">Status</th>
                  <th class="px-5 py-3 font-sans text-label-meta text-slate-secondary uppercase tracking-wider text-right">Aksi</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-border-default">
                <tr v-if="importHistory.length === 0" class="text-center">
                  <td colspan="5" class="py-8 text-xs text-slate-secondary italic">
                    Belum ada riwayat batch import.
                  </td>
                </tr>

                <tr v-for="imp in importHistory" :key="imp.id" class="hover:bg-ice-blue/50 transition-colors">
                  <td class="px-5 py-3">
                    <p class="font-sans text-body-semibold text-dark-navy">{{ imp.original_filename || imp.file_name || 'Batch Data' }}</p>
                    <p class="font-mono text-[11px] text-slate-secondary">{{ imp.created_at || 'Baru saja' }}</p>
                  </td>
                  <td class="px-5 py-3 font-mono text-xs text-dark-navy">{{ imp.total_rows || 0 }}</td>
                  <td class="px-5 py-3 font-mono text-xs text-bps-green-success font-bold">{{ imp.success_rows ?? imp.valid_rows ?? 0 }}</td>
                  <td class="px-5 py-3">
                    <span
                      class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold uppercase"
                      :class="[
                        imp.status === 'COMMITTED'
                          ? 'bg-soft-green text-bps-green-success'
                          : imp.status === 'COMMITTING'
                            ? 'bg-soft-blue text-bps-blue-primary'
                          : 'bg-soft-orange text-bps-orange-secondary'
                      ]"
                    >
                      {{ imp.status || 'PENDING' }}
                    </span>
                  </td>
                  <td class="px-5 py-3 text-right">
                    <button
                      v-if="['PREVIEWED', 'PARSED', 'COMMITTING'].includes(imp.status)"
                      @click="commitImport(imp)"
                      :disabled="committingImportId !== null"
                      class="inline-flex items-center gap-1 px-2.5 py-1 text-xs font-bold text-white bg-bps-green-success hover:bg-bps-green-success/90 rounded-lg transition-colors shadow-xs disabled:cursor-not-allowed disabled:opacity-50"
                    >
                      <span
                        v-if="committingImportId === imp.id"
                        class="material-symbols-outlined text-sm animate-spin"
                      >progress_activity</span>
                      {{ imp.status === 'COMMITTING' ? 'Lanjutkan Commit' : 'Commit' }}
                    </button>
                    <span v-else class="text-xs text-slate-secondary italic">Selesai</span>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- Right Column: Standard Format & Tips (Span 1) -->
      <div class="space-y-6">
        <!-- Guidelines Card -->
        <div class="bg-surface-white border border-border-default rounded-2xl p-6 elevation-sm">
          <h3 class="font-headline text-headline-sm font-bold text-dark-navy mb-4 flex items-center gap-2">
            <span class="material-symbols-outlined text-bps-blue-primary">info</span>
            Ketentuan Format Data
          </h3>

          <div class="space-y-3 font-sans text-xs text-slate-body">
            <div class="p-3 bg-ice-blue rounded-xl border border-border-default space-y-1">
              <span class="font-bold text-dark-navy">1. Kolom Wajib</span>
              <p><code>nama_usaha</code> wajib terisi. <code>assignment_id</code> dipakai untuk menandai record duplikat.</p>
            </div>
            <div class="p-3 bg-ice-blue rounded-xl border border-border-default space-y-1">
              <span class="font-bold text-dark-navy">2. Kode SLS 16-Digit</span>
              <p>Gunakan kolom <code>sls</code>. Nilai kosong tetap dapat di-import, tetapi ditandai sebagai warning.</p>
            </div>
            <div class="p-3 bg-ice-blue rounded-xl border border-border-default space-y-1">
              <span class="font-bold text-dark-navy">3. Penanganan Duplikat</span>
              <p>Assignment ID yang berulang tetap di-import dan otomatis masuk antrean review duplikat.</p>
            </div>
          </div>
        </div>
      </div>
    </div>

    <Teleport to="body">
      <div
        v-if="committingImportId !== null"
        class="fixed inset-0 z-[100] flex items-center justify-center bg-dark-navy/55 p-4 backdrop-blur-sm"
        role="dialog"
        aria-modal="true"
        aria-labelledby="commit-progress-title"
      >
        <div
          class="w-full max-w-md rounded-2xl border border-border-default bg-surface-white p-6 text-center elevation-lg"
          aria-live="polite"
        >
          <div class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-2xl bg-soft-blue text-bps-blue-primary">
            <span class="material-symbols-outlined animate-spin text-3xl">progress_activity</span>
          </div>
          <h2 id="commit-progress-title" class="font-headline text-headline-md font-bold text-dark-navy">
            Memproses commit ke database
          </h2>
          <p class="mt-2 text-sm text-slate-secondary">
            {{ commitProgress.committedCount.toLocaleString('id-ID') }} dari
            {{ commitProgress.totalCount.toLocaleString('id-ID') }} data sudah tersimpan
          </p>
          <div class="mt-5 h-3 w-full overflow-hidden rounded-full bg-surface-variant">
            <div
              class="h-full rounded-full bg-bps-green-success transition-all duration-300"
              :style="{ width: commitProgress.percentage + '%' }"
            ></div>
          </div>
          <div class="mt-2 flex items-center justify-between text-xs font-bold text-slate-body">
            <span>{{ commitProgress.message }}</span>
            <span class="font-mono text-bps-green-success">{{ commitProgress.percentage }}%</span>
          </div>
          <p class="mt-5 rounded-xl bg-ice-blue px-4 py-3 text-xs text-slate-secondary">
            Mohon jangan tutup halaman sampai proses selesai. Jika koneksi terputus, data yang telah tersimpan tetap aman dan proses dapat dilanjutkan.
          </p>
        </div>
      </div>
    </Teleport>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue';
import http from '../api/http';
import { useModal } from '../composables/useModal';
import { useToast } from '../composables/useToast';

const modal = useModal();
const toast = useToast();

const isDragging = ref(false);
const uploading = ref(false);
const uploadProgress = ref(0);
const selectedFileName = ref('');
const importHistory = ref<any[]>([]);
const commitChunkPresets = [200, 500, 1000, 2000, 5000];
const commitChunkSize = ref(200);
const committingImportId = ref<number | null>(null);
const commitProgress = ref({
  committedCount: 0,
  totalCount: 0,
  percentage: 0,
  message: 'Menyiapkan data...',
});

function downloadSampleTemplate() {
  const csvContent = 'data:text/csv;charset=utf-8,' +
    'assignment_id,level_2_name,sls,nama_usaha,skala_usaha,nama_komersial,idsbr,nib,keg_utama,assignment_date_modified,keb,status_keberadaan,jml_usaha,rn\n' +
    'contoh-assignment-001,PALU,7271011002000400,TOKO MAKMUR,UMK,,27799502,,,2026-08-28 09:00:00,00,0. Tidak Ditemukan,1,1\n' +
    'contoh-assignment-002,PALU,7271011002000500,WARUNG SEDAP,UMK,,27799503,,,2026-08-28 09:05:00,00,0. Tidak Ditemukan,1,1\n';
  const encodedUri = encodeURI(csvContent);
  const link = document.createElement('a');
  link.setAttribute('href', encodedUri);
  link.setAttribute('download', 'template_import_usaha_palu_terbaru.csv');
  document.body.appendChild(link);
  link.click();
  document.body.removeChild(link);
}

function handleFileInput(event: any) {
  const file = event.target.files?.[0];
  if (file) {
    processUpload(file);
  }
}

function handleFileDrop(event: DragEvent) {
  isDragging.value = false;
  const file = event.dataTransfer?.files?.[0];
  if (file) {
    processUpload(file);
  }
}

async function processUpload(file: File) {
  uploading.value = true;
  selectedFileName.value = file.name;
  uploadProgress.value = 20;

  const formData = new FormData();
  formData.append('file', file);

  try {
    uploadProgress.value = 60;
    const res = await http.post('/imports', formData, {
      headers: { 'Content-Type': 'multipart/form-data' },
    });
    uploadProgress.value = 100;
    toast.success('File berhasil diunggah dan dianalisis!', 'Upload Sukses');
    loadImportHistory();
  } catch (err: any) {
    toast.error(err.response?.data?.message || 'Gagal mengunggah file.', 'Upload Gagal');
  } finally {
    setTimeout(() => {
      uploading.value = false;
      uploadProgress.value = 0;
    }, 800);
  }
}

async function loadImportHistory() {
  try {
    const res = await http.get('/imports');
    if (res.data?.data) {
      importHistory.value = res.data.data;
    }
  } catch (err) {
    console.error('Error loading import history:', err);
  }
}

function normalizeCommitChunkSize() {
  const numericChunkSize = Number(commitChunkSize.value);

  if (!Number.isFinite(numericChunkSize)) {
    commitChunkSize.value = 200;
    return;
  }

  commitChunkSize.value = Math.min(5000, Math.max(200, Math.round(numericChunkSize)));
}

async function commitImport(imp: any) {
  normalizeCommitChunkSize();
  const isResuming = imp.status === 'COMMITTING';
  const confirmed = await modal.confirm({
    title: isResuming ? 'Lanjutkan Commit Batch' : 'Commit Batch Import',
    message: isResuming
      ? `Lanjutkan dari data terakhir dengan ${commitChunkSize.value.toLocaleString('id-ID')} baris per request?`
      : `Masukkan seluruh data batch ke data master dengan ${commitChunkSize.value.toLocaleString('id-ID')} baris per request?`,
    type: 'success',
    icon: 'task_alt',
    confirmText: isResuming ? 'Ya, Lanjutkan Commit' : 'Ya, Commit ke Database',
    cancelText: 'Batal',
  });

  if (confirmed) {
    const initialCommittedCount = Number(imp.businesses_count || 0);
    const initialTotalCount = Number(imp.success_rows ?? imp.valid_rows ?? imp.total_rows ?? 0);
    committingImportId.value = imp.id;
    commitProgress.value = {
      committedCount: initialCommittedCount,
      totalCount: initialTotalCount,
      percentage: initialTotalCount > 0 ? Math.floor((initialCommittedCount / initialTotalCount) * 100) : 0,
      message: isResuming ? 'Melanjutkan commit...' : 'Menyiapkan data...',
    };

    try {
      while (true) {
            const response = await http.post(`/imports/${imp.id}/commit`, {
              chunk_size: commitChunkSize.value,
            });
        const progress = response.data?.data;

        commitProgress.value = {
          committedCount: Number(progress.committed_count || 0),
          totalCount: Number(progress.total_count || 0),
          percentage: Number(progress.progress_percentage || 0),
          message: progress.complete ? 'Commit selesai.' : 'Menyimpan bagian berikutnya...',
        };

        const historyItem = importHistory.value.find((item) => item.id === imp.id);
        if (historyItem) {
          historyItem.status = progress.complete ? 'COMMITTED' : 'COMMITTING';
          historyItem.businesses_count = progress.committed_count;
        }

        if (progress.complete) {
          break;
        }
      }

      toast.success('Batch data usaha berhasil di-commit ke database!');
      await loadImportHistory();
    } catch (err: any) {
      toast.error(
        err.response?.data?.message || 'Commit terhenti. Progres yang sudah tersimpan tetap aman; klik Lanjutkan Commit untuk melanjutkan.',
      );
      await loadImportHistory();
    } finally {
      committingImportId.value = null;
    }
  }
}

onMounted(() => {
  loadImportHistory();
});
</script>
