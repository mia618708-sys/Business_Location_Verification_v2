<template>
  <div class="space-y-6">
    <!-- Header Section -->
    <div class="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-4">
      <div>
        <h1 class="font-headline text-headline-lg font-extrabold text-dark-navy tracking-tight">Review Duplikasi Usaha</h1>
        <p class="font-sans text-body-regular text-slate-secondary mt-0.5">
          Tinjau dan kelola potensi data ganda berdasarkan kemiripan nama fonetik, SLS, dan kedekatan koordinat.
        </p>
      </div>

      <!-- Unified Compact Action Toolbar -->
      <div class="flex items-center gap-2 bg-surface-white border border-border-default rounded-2xl p-1.5 elevation-sm shadow-2xs self-stretch sm:self-auto justify-between sm:justify-end">
        <!-- View Mode Switcher -->
        <div class="flex items-center bg-ice-blue border border-border-default rounded-xl p-0.5">
          <button
            @click="viewMode = 'card'"
            class="px-2.5 py-1 rounded-lg font-sans text-xs font-bold transition-all flex items-center gap-1.5"
            :class="viewMode === 'card' ? 'bg-surface-white text-bps-blue-primary shadow-xs' : 'text-slate-secondary hover:text-dark-navy'"
            title="Mode Kartu Komparasi 1-per-1"
          >
            <span class="material-symbols-outlined text-base">splitscreen</span>
            <span>Komparasi</span>
          </button>
          <button
            @click="viewMode = 'table'"
            class="px-2.5 py-1 rounded-lg font-sans text-xs font-bold transition-all flex items-center gap-1.5"
            :class="viewMode === 'table' ? 'bg-surface-white text-bps-blue-primary shadow-xs' : 'text-slate-secondary hover:text-dark-navy'"
            title="Mode Tabel Multi-Baris (Hingga 100 data)"
          >
            <span class="material-symbols-outlined text-base">table_rows</span>
            <span>Tabel (100)</span>
          </button>
        </div>

        <div class="h-5 w-px bg-border-default hidden sm:block"></div>

        <!-- Scan Button -->
        <button
          @click="runDuplicateScan"
          :disabled="scanning || bulkMerging"
          class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-surface-white border border-border-default hover:bg-ice-blue text-slate-body rounded-xl font-sans text-xs font-bold transition-colors disabled:opacity-50"
          title="Pindai Ulang Duplikasi"
        >
          <span class="material-symbols-outlined text-base text-bps-blue-primary" :class="{ 'animate-spin': scanning }">
            {{ scanning ? 'progress_activity' : 'radar' }}
          </span>
          <span>{{ scanning ? 'Memindai...' : scanCursor > 0 ? 'Lanjutkan Pindai' : 'Pindai' }}</span>
        </button>

        <!-- Bulk Merge Action Button -->
        <button
          @click="openBulkMergeModal"
          :disabled="scanning || bulkMerging || pendingCount === 0"
          class="inline-flex items-center gap-1.5 px-3.5 py-1.5 bg-bps-blue-primary hover:bg-bps-blue-hover text-white rounded-xl font-sans text-xs font-bold transition-all shadow-xs disabled:opacity-50 whitespace-nowrap"
          title="Gabungkan Semua Duplikat ke Data Utama"
        >
          <span class="material-symbols-outlined text-base">auto_fix_high</span>
          <span>Gabungkan Semua</span>
        </button>
      </div>
    </div>

    <!-- Summary Stats Row -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
      <div class="bg-surface-white border border-border-default rounded-2xl p-4 flex items-center gap-4 elevation-sm">
        <div class="w-12 h-12 rounded-xl bg-soft-orange flex items-center justify-center text-secondary">
          <span class="material-symbols-outlined text-2xl">content_copy</span>
        </div>
        <div>
          <p class="font-sans text-label-meta text-slate-secondary uppercase tracking-wider font-bold">Menunggu Review</p>
          <p class="font-headline text-headline-md font-extrabold text-dark-navy">{{ pendingCount.toLocaleString('id-ID') }} Pasang</p>
        </div>
      </div>

      <div class="bg-surface-white border border-border-default rounded-2xl p-4 flex items-center gap-4 elevation-sm">
        <div class="w-12 h-12 rounded-xl bg-soft-green flex items-center justify-center text-bps-green-success">
          <span class="material-symbols-outlined text-2xl">check_circle</span>
        </div>
        <div>
          <p class="font-sans text-label-meta text-slate-secondary uppercase tracking-wider font-bold">Sudah Diproses</p>
          <p class="font-headline text-headline-md font-extrabold text-dark-navy">{{ processedCount.toLocaleString('id-ID') }} Pasang</p>
        </div>
      </div>

      <div class="bg-surface-white border border-border-default rounded-2xl p-4 flex items-center gap-4 elevation-sm">
        <div class="w-12 h-12 rounded-xl bg-soft-blue flex items-center justify-center text-bps-blue-primary">
          <span class="material-symbols-outlined text-2xl">filter_list</span>
        </div>
        <div>
          <p class="font-sans text-label-meta text-slate-secondary uppercase tracking-wider font-bold">Hasil Filter Saat Ini</p>
          <p class="font-headline text-headline-md font-extrabold text-dark-navy">{{ totalCandidates.toLocaleString('id-ID') }} Pasang</p>
        </div>
      </div>
    </div>

    <!-- Filters & Search Toolbar -->
    <div class="bg-surface-white border border-border-default rounded-2xl p-3.5 elevation-sm flex flex-wrap items-center justify-between gap-3">
      <div class="flex flex-wrap items-center gap-2.5 flex-1 min-w-[280px]">
        <!-- Search Query Input -->
        <div class="relative flex-1 min-w-[200px] max-w-sm">
          <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-slate-secondary text-base">search</span>
          <input
            v-model="searchQuery"
            @input="onFilterChange"
            type="text"
            placeholder="Cari nama usaha, alamat, SLS..."
            class="w-full pl-9 pr-3 py-1.5 bg-ice-blue border border-border-default rounded-xl text-xs text-dark-navy focus:outline-none focus:ring-1 focus:ring-primary font-sans"
          />
        </div>

        <!-- Score Range Filter Dropdown -->
        <select
          v-model="scoreFilter"
          @change="onFilterChange"
          class="px-3 py-1.5 bg-ice-blue border border-border-default rounded-xl text-xs font-semibold text-slate-body focus:outline-none focus:ring-1 focus:ring-primary cursor-pointer"
        >
          <option value="">Semua Kemiripan</option>
          <option value="100">100% (Sama Identik)</option>
          <option value="90-99">90% – 99% (Sangat Kuat)</option>
          <option value="80-89">80% – 89% (Kuat / Brand Sama)</option>
          <option value="70-79">70% – 79% (Sedang)</option>
          <option value="60-69">60% – 69% (Cukup)</option>
          <option value="lte-59">≤ 59% (Rendah / Peninjauan Manual)</option>
          <option value="gte-80">≥ 80% (Semua Rekomendasi Gabung)</option>
        </select>

        <!-- Status Filter Dropdown -->
        <select
          v-model="statusFilter"
          @change="onFilterChange"
          class="px-3 py-1.5 bg-ice-blue border border-border-default rounded-xl text-xs font-semibold text-slate-body focus:outline-none focus:ring-1 focus:ring-primary cursor-pointer"
        >
          <option value="PENDING">Status: Menunggu Review</option>
          <option value="MERGED">Status: Sudah Digabungkan</option>
          <option value="NOT_DUPLICATE">Status: Bukan Duplikat</option>
          <option value="CONFIRMED_DUPLICATE">Status: Dikonfirmasi Duplikat</option>
          <option value="">Semua Status</option>
        </select>
      </div>

      <div class="flex items-center gap-2">
        <!-- Page Size Selector (for Table Mode) -->
        <div v-if="viewMode === 'table'" class="flex items-center gap-1.5 text-xs text-slate-secondary">
          <span class="font-sans">Tampilkan:</span>
          <select
            v-model="pageSize"
            @change="onFilterChange"
            class="px-2.5 py-1 bg-ice-blue border border-border-default rounded-lg text-xs font-bold text-dark-navy focus:outline-none cursor-pointer"
          >
            <option :value="20">20 baris</option>
            <option :value="50">50 baris</option>
            <option :value="100">100 baris</option>
          </select>
        </div>

        <button
          v-if="searchQuery || scoreFilter || statusFilter !== 'PENDING' || pageSize !== 20"
          @click="resetFilters"
          class="p-1.5 text-slate-secondary hover:text-error hover:bg-error-container/30 rounded-lg transition-colors flex items-center justify-center"
          title="Reset Semua Filter"
        >
          <span class="material-symbols-outlined text-base">filter_alt_off</span>
        </button>
      </div>
    </div>

    <!-- Loading State -->
    <div v-if="loading" class="bg-surface-white border border-border-default rounded-2xl p-12 text-center elevation-sm">
      <span class="material-symbols-outlined text-4xl text-bps-blue-primary animate-spin">progress_activity</span>
      <p class="font-sans text-xs text-slate-secondary mt-2">Memuat data duplikasi...</p>
    </div>

    <!-- Empty State -->
    <div v-else-if="duplicatePairs.length === 0" class="bg-surface-white border border-border-default rounded-2xl p-12 text-center elevation-sm">
      <div class="w-16 h-16 rounded-2xl bg-soft-green text-bps-green-success flex items-center justify-center mx-auto mb-3 shadow-xs">
        <span class="material-symbols-outlined text-4xl">verified</span>
      </div>
      <h3 class="font-headline text-headline-md font-bold text-dark-navy">Tidak Ada Data Duplikasi Sesuai Filter</h3>
      <p class="font-sans text-xs text-slate-secondary mt-1 max-w-md mx-auto">
        Tidak ditemukan pasangan duplikat yang cocok dengan filter saat ini. Silakan ubah filter atau tekan tombol <b>Pindai Ulang Duplikasi</b>.
      </p>
      <button
        @click="resetFilters"
        class="mt-4 px-4 py-2 bg-ice-blue border border-border-default text-bps-blue-primary rounded-xl font-sans text-xs font-bold hover:bg-surface-white transition-colors"
      >
        Reset Filter
      </button>
    </div>

    <!-- VIEW MODE 1: Table Grid View (Up to 100 rows) -->
    <div v-else-if="viewMode === 'table'" class="bg-surface-white border border-border-default rounded-2xl elevation-sm overflow-hidden">
      <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
          <thead>
            <tr class="bg-ice-blue border-b border-border-default text-[11px] font-bold text-slate-secondary uppercase tracking-wider">
              <th class="py-3.5 px-4 w-12 text-center">#</th>
              <th class="py-3.5 px-4 w-36">Kemiripan</th>
              <th class="py-3.5 px-4 min-w-[240px]">Data Utama (A)</th>
              <th class="py-3.5 px-4 min-w-[240px]">Kandidat Duplikat (B)</th>
              <th class="py-3.5 px-4 w-28 text-center">Status</th>
              <th class="py-3.5 px-4 w-40 text-right">Aksi</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-border-default text-xs font-sans">
            <tr
              v-for="(pair, index) in duplicatePairs"
              :key="pair.id"
              class="hover:bg-ice-blue/40 transition-colors group"
            >
              <!-- Index Number -->
              <td class="py-3.5 px-4 text-center font-mono text-slate-secondary">
                {{ ((currentPage - 1) * pageSize) + index + 1 }}
              </td>

              <!-- Similarity Score & Badges -->
              <td class="py-3.5 px-4">
                <div class="flex items-center gap-2">
                  <span
                    class="font-headline font-extrabold text-xs px-2 py-0.5 rounded-full"
                    :class="getScoreBadgeClass(pair.total_score)"
                  >
                    {{ Math.round(pair.total_score) }}%
                  </span>
                </div>
                <div class="flex flex-wrap gap-1 mt-1.5">
                  <span
                    v-for="reason in (pair.reasons || []).slice(0, 2)"
                    :key="reason"
                    class="px-1.5 py-0.2 rounded text-[9px] font-mono font-semibold bg-surface-variant text-slate-secondary"
                  >
                    {{ formatReason(reason) }}
                  </span>
                </div>
              </td>

              <!-- Data Utama A -->
              <td class="py-3.5 px-4">
                <div class="font-bold text-dark-navy font-headline flex items-center gap-1.5">
                  <span>{{ pair.source_business?.original_name || pair.sourceBusiness?.original_name || 'N/A' }}</span>
                  <span class="text-[10px] font-mono text-slate-secondary bg-ice-blue px-1.5 rounded">ID: {{ pair.source_business_id }}</span>
                </div>
                <p class="text-[11px] text-slate-secondary mt-0.5 line-clamp-1">
                  {{ pair.source_business?.address || pair.sourceBusiness?.address || 'Palu, Sulteng' }}
                </p>
                <span class="text-[10px] font-mono text-bps-blue-primary bg-ice-blue px-1.5 py-0.5 rounded mt-1 inline-block">
                  SLS: {{ pair.source_business?.sls_code || pair.sourceBusiness?.sls_code || 'Unassigned' }}
                </span>
              </td>

              <!-- Kandidat Duplikat B -->
              <td class="py-3.5 px-4">
                <div class="font-bold text-dark-navy font-headline flex items-center gap-1.5">
                  <span>{{ pair.candidate_business?.original_name || pair.candidateBusiness?.original_name || 'N/A' }}</span>
                  <span class="text-[10px] font-mono text-slate-secondary bg-ice-blue px-1.5 rounded">ID: {{ pair.candidate_business_id }}</span>
                </div>
                <p class="text-[11px] text-slate-secondary mt-0.5 line-clamp-1">
                  {{ pair.candidate_business?.address || pair.candidateBusiness?.address || 'Palu, Sulteng' }}
                </p>
                <span class="text-[10px] font-mono text-secondary bg-soft-orange px-1.5 py-0.5 rounded mt-1 inline-block">
                  SLS: {{ pair.candidate_business?.sls_code || pair.candidateBusiness?.sls_code || 'Unassigned' }}
                </span>
              </td>

              <!-- Status Badge -->
              <td class="py-3.5 px-4 text-center">
                <span
                  class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase"
                  :class="getStatusBadgeClass(pair.status)"
                >
                  {{ pair.status || 'PENDING' }}
                </span>
              </td>

              <!-- Row Action Buttons -->
              <td class="py-3.5 px-4 text-right">
                <div class="flex items-center justify-end gap-1.5">
                  <button
                    @click="openCardViewForPair(index)"
                    class="p-1.5 rounded-lg text-slate-secondary hover:text-bps-blue-primary hover:bg-ice-blue transition-colors"
                    title="Tinjau Detail Kasus Ini"
                  >
                    <span class="material-symbols-outlined text-base">visibility</span>
                  </button>
                  <button
                    v-if="pair.status === 'PENDING'"
                    @click="rejectSpecificPair(pair)"
                    class="p-1.5 rounded-lg text-slate-secondary hover:text-error hover:bg-error-container/30 transition-colors"
                    title="Bukan Duplikat (Abaikan)"
                  >
                    <span class="material-symbols-outlined text-base">close</span>
                  </button>
                  <button
                    v-if="pair.status === 'PENDING'"
                    @click="mergeSpecificPair(pair)"
                    class="px-2.5 py-1 bg-bps-blue-primary hover:bg-bps-blue-hover text-white rounded-lg text-[11px] font-bold transition-all shadow-xs flex items-center gap-1"
                    title="Gabungkan B ke Data Utama A"
                  >
                    <span class="material-symbols-outlined text-xs">merge</span>
                    <span>Gabung</span>
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Table Pagination Bar -->
      <div class="p-4 bg-surface-white border-t border-border-default flex flex-col sm:flex-row items-center justify-between gap-3 text-xs">
        <div class="text-slate-secondary font-sans">
          Menampilkan baris <b>{{ ((currentPage - 1) * pageSize) + 1 }}</b> - <b>{{ Math.min(currentPage * pageSize, totalCandidates) }}</b> dari total <b>{{ totalCandidates.toLocaleString('id-ID') }}</b> pasangan duplikat
        </div>

        <div class="flex items-center gap-1">
          <button
            @click="loadPage(1)"
            :disabled="currentPage === 1 || loading"
            class="px-2 py-1 rounded-lg border border-border-default hover:bg-ice-blue disabled:opacity-30"
            title="Halaman Pertama"
          >
            <span class="material-symbols-outlined text-sm">first_page</span>
          </button>
          <button
            @click="loadPage(currentPage - 1)"
            :disabled="currentPage <= 1 || loading"
            class="px-2.5 py-1 rounded-lg border border-border-default hover:bg-ice-blue disabled:opacity-30 font-bold"
          >
            Sebelumnya
          </button>
          <span class="px-3 py-1 font-bold font-mono text-dark-navy bg-ice-blue rounded-lg border border-border-default">
            {{ currentPage }} / {{ lastPage }}
          </span>
          <button
            @click="loadPage(currentPage + 1)"
            :disabled="currentPage >= lastPage || loading"
            class="px-2.5 py-1 rounded-lg border border-border-default hover:bg-ice-blue disabled:opacity-30 font-bold text-bps-blue-primary"
          >
            Selanjutnya
          </button>
          <button
            @click="loadPage(lastPage)"
            :disabled="currentPage === lastPage || loading"
            class="px-2 py-1 rounded-lg border border-border-default hover:bg-ice-blue disabled:opacity-30"
            title="Halaman Terakhir"
          >
            <span class="material-symbols-outlined text-sm">last_page</span>
          </button>
        </div>
      </div>
    </div>

    <!-- VIEW MODE 2: Single Side-by-Side Comparator Card -->
    <div v-else class="bg-surface-white border border-border-default rounded-2xl elevation-sm overflow-hidden relative">
      <!-- Top Similarity & Navigation Ribbon Header -->
      <div class="p-3.5 bg-ice-blue border-b border-border-default flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-3">
          <span class="font-sans text-xs font-bold text-dark-navy flex items-center gap-1.5">
            <span class="material-symbols-outlined text-base text-bps-blue-primary">compare_arrows</span>
            Kasus Duplikasi #{{ currentPair?.id }}
          </span>

          <!-- Case Navigator Widget Inside Card Ribbon -->
          <div v-if="totalCandidates > 0" class="flex items-center bg-surface-white border border-border-default rounded-xl p-0.5 shadow-2xs">
            <button
              @click="loadPreviousDuplicate"
              :disabled="currentPosition <= 1 || loading"
              class="h-6 w-6 flex items-center justify-center rounded-lg hover:bg-ice-blue text-slate-body hover:text-dark-navy transition-colors disabled:opacity-30"
              title="Kasus Sebelumnya"
            >
              <span class="material-symbols-outlined text-base">chevron_left</span>
            </button>
            <span class="text-xs font-bold font-mono text-dark-navy px-2.5 whitespace-nowrap">
              {{ currentPosition.toLocaleString('id-ID') }} <span class="text-slate-secondary font-normal font-sans">dari</span> {{ totalCandidates.toLocaleString('id-ID') }}
            </span>
            <button
              @click="loadNextDuplicate"
              :disabled="currentPosition >= totalCandidates || loading"
              class="h-6 w-6 flex items-center justify-center rounded-lg hover:bg-ice-blue text-bps-blue-primary transition-colors disabled:opacity-30"
              title="Kasus Berikutnya"
            >
              <span class="material-symbols-outlined text-base">chevron_right</span>
            </button>
          </div>
        </div>

        <div class="flex items-center gap-2 bg-surface-white px-3 py-1 rounded-full border border-border-default shadow-xs">
          <span class="font-sans text-[11px] font-bold text-secondary">Tingkat Kemiripan:</span>
          <span
            class="font-headline font-extrabold text-xs px-2.5 py-0.5 rounded-full"
            :class="getScoreBadgeClass(currentPair?.total_score)"
          >
            {{ similarityScore }}%
          </span>
        </div>
      </div>

      <div class="grid grid-cols-1 md:grid-cols-2 divide-y md:divide-y-0 md:divide-x divide-border-default relative">
        <!-- Column A: Data Utama -->
        <div class="p-6 md:p-8 flex flex-col gap-5 bg-surface-white">
          <div class="inline-flex">
            <span class="bg-soft-blue text-bps-blue-primary font-sans text-label-meta font-bold px-3 py-1 rounded-full uppercase tracking-wider border border-primary-fixed-dim/50">
              Data Utama (A) — ID #{{ sourceBiz?.id }}
            </span>
          </div>
          <div>
            <h3 class="font-headline text-headline-md font-bold text-dark-navy">
              {{ sourceBiz?.original_name }}
            </h3>
            <p class="font-sans text-body-regular text-slate-secondary mt-1">
              {{ sourceBiz?.raw_address || sourceBiz?.address || 'Palu, Sulawesi Tengah' }}
            </p>
          </div>

          <div class="grid gap-3 bg-ice-blue p-4 rounded-xl border border-border-default text-xs">
            <div>
              <p class="font-sans text-label-meta text-slate-secondary uppercase mb-1 font-bold">KODE SLS (16-DIGIT)</p>
              <p class="font-mono text-dark-navy bg-surface-white px-2.5 py-1 rounded-lg border border-border-default inline-block font-bold">
                {{ sourceBiz?.sls_code || 'Unassigned' }}
              </p>
            </div>
            <div>
              <p class="font-sans text-label-meta text-slate-secondary uppercase mb-1 font-bold">KOORDINAT (LAT/LONG)</p>
              <p class="font-mono text-bps-blue-primary bg-surface-white px-2.5 py-1 rounded-lg border border-border-default inline-block font-bold">
                {{ sourceBiz?.latitude ? `${Number(sourceBiz.latitude).toFixed(5)}, ${Number(sourceBiz.longitude).toFixed(5)}` : 'Belum Terpetakan' }}
              </p>
            </div>
          </div>
        </div>

        <!-- Column B: Kandidat Duplikat -->
        <div class="p-6 md:p-8 flex flex-col gap-5 bg-main-background">
          <div class="inline-flex">
            <span class="bg-soft-orange text-secondary font-sans text-label-meta font-bold px-3 py-1 rounded-full uppercase tracking-wider border border-secondary-container/30">
              Kandidat Duplikat (B) — ID #{{ candidateBiz?.id }}
            </span>
          </div>
          <div>
            <h3 class="font-headline text-headline-md font-bold text-dark-navy">
              {{ candidateBiz?.original_name }}
            </h3>
            <p class="font-sans text-body-regular text-slate-secondary mt-1">
              {{ candidateBiz?.raw_address || candidateBiz?.address || 'Palu, Sulawesi Tengah' }}
            </p>
          </div>

          <div class="grid gap-3 bg-surface-white p-4 rounded-xl border border-border-default text-xs">
            <div>
              <p class="font-sans text-label-meta text-slate-secondary uppercase mb-1 font-bold">KODE SLS (16-DIGIT)</p>
              <p class="font-mono text-dark-navy bg-ice-blue px-2.5 py-1 rounded-lg border border-border-default inline-block font-bold">
                {{ candidateBiz?.sls_code || 'Unassigned' }}
              </p>
            </div>
            <div>
              <p class="font-sans text-label-meta text-slate-secondary uppercase mb-1 font-bold">KOORDINAT (LAT/LONG)</p>
              <p class="font-mono text-bps-blue-primary bg-ice-blue px-2.5 py-1 rounded-lg border border-border-default inline-block font-bold">
                {{ candidateBiz?.latitude ? `${Number(candidateBiz.latitude).toFixed(5)}, ${Number(candidateBiz.longitude).toFixed(5)}` : 'Belum Terpetakan' }}
              </p>
            </div>
          </div>
        </div>
      </div>

      <!-- Action Confirmation Bar -->
      <div class="p-4 border-t border-border-default bg-surface-white flex flex-wrap items-center justify-between gap-3">
        <div class="text-xs text-slate-secondary">
          Penggabungan data akan memindahkan seluruh riwayat dan menonaktifkan data duplikat secara aman.
        </div>
        <div class="flex items-center gap-2">
          <button
            @click="rejectDuplicate"
            class="px-4 py-2 bg-surface-white border border-border-default text-dark-navy rounded-xl font-sans text-xs font-semibold hover:bg-ice-blue transition-colors"
          >
            Bukan Duplikat (Abaikan)
          </button>
          <button
            @click="mergeDuplicate"
            class="px-5 py-2 bg-bps-blue-primary hover:bg-bps-blue-hover text-white rounded-xl font-sans text-xs font-bold transition-all shadow-xs flex items-center gap-1.5"
          >
            <span class="material-symbols-outlined text-base">merge</span>
            <span>Gabungkan ke Data Utama (A)</span>
          </button>
        </div>
      </div>
    </div>

    <!-- Modal: Konfigurasi Bulk Merge Duplikat -->
    <Teleport to="body">
      <div
        v-if="showBulkMergeModal"
        class="fixed inset-0 z-[100] flex items-center justify-center bg-dark-navy/55 p-4 backdrop-blur-sm"
        role="dialog"
        aria-modal="true"
      >
        <div class="w-full max-w-lg rounded-2xl border border-border-default bg-surface-white p-6 elevation-lg space-y-5 animate-fade-in">
          <div class="flex items-start justify-between gap-3 border-b border-border-default pb-4">
            <div class="flex items-center gap-3">
              <div class="w-10 h-10 rounded-xl bg-soft-blue text-bps-blue-primary flex items-center justify-center">
                <span class="material-symbols-outlined text-2xl">auto_fix_high</span>
              </div>
              <div>
                <h2 class="font-headline text-headline-sm font-bold text-dark-navy">
                  Gabungkan Semua ke Data Utama
                </h2>
                <p class="text-xs text-slate-secondary mt-0.5">
                  Gabungkan kandidat duplikat secara massal ke record utama (A) berdasarkan batas skor kemiripan.
                </p>
              </div>
            </div>
            <button
              @click="showBulkMergeModal = false"
              class="text-slate-secondary hover:text-dark-navy p-1 rounded-lg hover:bg-ice-blue transition-colors"
            >
              <span class="material-symbols-outlined text-lg">close</span>
            </button>
          </div>

          <!-- Minimum Score Selector -->
          <div class="space-y-3 bg-ice-blue p-4 rounded-xl border border-border-default">
            <div class="flex items-center justify-between">
              <label class="text-xs font-bold text-dark-navy">Batas Skor Kemiripan Minimal:</label>
              <span class="font-mono text-sm font-bold text-bps-blue-primary bg-surface-white px-2.5 py-0.5 rounded-lg border border-border-default">
                {{ bulkMinimumScore }}%
              </span>
            </div>

            <input
              type="range"
              v-model.number="bulkMinimumScore"
              @change="fetchBulkSummary"
              min="50"
              max="100"
              step="5"
              class="w-full h-2 bg-surface-variant rounded-lg appearance-none cursor-pointer accent-bps-blue-primary"
            />

            <div class="flex items-center justify-between gap-1.5 pt-1">
              <span class="text-[10px] text-slate-secondary font-mono">50% (Longgar)</span>
              <div class="flex items-center gap-1.5">
                <button
                  v-for="scorePreset in [70, 80, 90, 95]"
                  :key="scorePreset"
                  type="button"
                  @click="bulkMinimumScore = scorePreset; fetchBulkSummary();"
                  class="px-2.5 py-1 rounded-md text-[10px] font-bold transition-colors"
                  :class="bulkMinimumScore === scorePreset ? 'bg-bps-blue-primary text-white' : 'bg-surface-white text-slate-secondary hover:bg-surface-variant'"
                >
                  {{ scorePreset }}%{{ scorePreset === 80 ? ' (Rekomendasi)' : '' }}
                </button>
              </div>
              <span class="text-[10px] text-slate-secondary font-mono">100% (Identik)</span>
            </div>
          </div>

          <!-- Live Summary Result Card -->
          <div class="p-4 rounded-xl border border-border-default bg-surface-white space-y-3">
            <div class="flex items-center justify-between">
              <span class="text-xs text-slate-secondary font-medium">Kandidat yang Memenuhi Syarat:</span>
              <span v-if="loadingBulkSummary" class="material-symbols-outlined text-sm text-bps-blue-primary animate-spin">progress_activity</span>
              <span v-else class="font-headline font-bold text-sm text-dark-navy">
                {{ bulkEligibleCount.toLocaleString('id-ID') }} Pasang
              </span>
            </div>

            <div class="p-3 bg-soft-green/50 border border-pastel-green rounded-lg text-xs text-slate-body flex items-start gap-2">
              <span class="material-symbols-outlined text-bps-green-success text-base shrink-0 mt-0.5">shield</span>
              <div>
                <p class="font-bold text-dark-navy">Proteksi Keamanan Data:</p>
                <ul class="list-disc list-inside text-[11px] text-slate-secondary space-y-0.5 mt-1">
                  <li>Data utama (A) dipertahankan, kandidat (B) dinonaktifkan secara aman (*soft delete*).</li>
                  <li>Data lama tersimpan lengkap dalam *snapshot riwayat* dan *audit log*.</li>
                  <li>Pasangan berkonflik atau bertumpang tindih akan dilewati otomatis untuk ditinjau manual.</li>
                </ul>
              </div>
            </div>
          </div>

          <!-- Modal Action Buttons -->
          <div class="flex items-center justify-end gap-2.5 pt-2">
            <button
              type="button"
              @click="showBulkMergeModal = false"
              class="px-4 py-2.5 bg-surface-white border border-border-default rounded-xl text-dark-navy text-xs font-semibold hover:bg-ice-blue transition-colors"
            >
              Batal
            </button>
            <button
              type="button"
              @click="startBulkMerge"
              :disabled="bulkEligibleCount === 0 || loadingBulkSummary"
              class="px-5 py-2.5 bg-bps-blue-primary hover:bg-bps-blue-hover text-white rounded-xl font-sans text-xs font-bold transition-all shadow-xs disabled:opacity-50 flex items-center gap-1.5"
            >
              <span class="material-symbols-outlined text-base">merge_type</span>
              <span>Mulai Gabungkan ({{ bulkEligibleCount }} Pasang)</span>
            </button>
          </div>
        </div>
      </div>
    </Teleport>

    <!-- Modal: Real-time Bulk Merge Progress -->
    <Teleport to="body">
      <div
        v-if="bulkMerging"
        class="fixed inset-0 z-[100] flex items-center justify-center bg-dark-navy/55 p-4 backdrop-blur-sm"
        role="dialog"
        aria-modal="true"
      >
        <div class="w-full max-w-md rounded-2xl border border-border-default bg-surface-white p-6 elevation-lg space-y-4" aria-live="polite">
          <div class="flex items-start gap-4">
            <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-soft-blue text-bps-blue-primary">
              <span class="material-symbols-outlined animate-spin text-2xl">progress_activity</span>
            </div>
            <div>
              <h2 class="font-headline text-headline-sm font-bold text-dark-navy">
                Penggabungan Massal Sedang Berjalan
              </h2>
              <p class="mt-1 text-xs text-slate-secondary">
                Batas skor: <b>{{ bulkMinimumScore }}%</b> • Memproses dalam batch kecil agar aman.
              </p>
            </div>
          </div>

          <div class="h-3 overflow-hidden rounded-full bg-surface-variant">
            <div
              class="h-full rounded-full bg-bps-blue-primary transition-all duration-300"
              :style="{ width: bulkMergeProgressPercentage + '%' }"
            ></div>
          </div>

          <div class="grid grid-cols-3 gap-2 text-center text-xs">
            <div class="bg-ice-blue p-2.5 rounded-xl border border-border-default">
              <span class="block text-[10px] text-slate-secondary">Digabungkan</span>
              <span class="font-bold text-bps-green-success font-mono">{{ bulkMergeMergedTotal.toLocaleString('id-ID') }}</span>
            </div>
            <div class="bg-ice-blue p-2.5 rounded-xl border border-border-default">
              <span class="block text-[10px] text-slate-secondary">Dilewati</span>
              <span class="font-bold text-secondary font-mono">{{ bulkMergeSkippedTotal.toLocaleString('id-ID') }}</span>
            </div>
            <div class="bg-ice-blue p-2.5 rounded-xl border border-border-default">
              <span class="block text-[10px] text-slate-secondary">Sisa Antrean</span>
              <span class="font-bold text-dark-navy font-mono">{{ bulkMergeRemaining.toLocaleString('id-ID') }}</span>
            </div>
          </div>

          <p class="rounded-xl bg-ice-blue px-4 py-2.5 text-[11px] text-slate-secondary">
            Penggabungan diproses per 10 pasangan untuk kestabilan koneksi.
          </p>
        </div>
      </div>
    </Teleport>

    <!-- Modal: Scan Progress -->
    <Teleport to="body">
      <div
        v-if="scanning"
        class="fixed inset-0 z-[100] flex items-center justify-center bg-dark-navy/55 p-4 backdrop-blur-sm"
        role="dialog"
        aria-modal="true"
        aria-labelledby="duplicate-scan-title"
      >
        <div class="w-full max-w-md rounded-2xl border border-border-default bg-surface-white p-6 elevation-lg" aria-live="polite">
          <div class="flex items-start gap-4">
            <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-soft-blue text-bps-blue-primary">
              <span class="material-symbols-outlined animate-spin text-2xl">progress_activity</span>
            </div>
            <div>
              <h2 id="duplicate-scan-title" class="font-headline text-headline-sm font-bold text-dark-navy">
                Pemindaian duplikasi sedang berjalan
              </h2>
              <p class="mt-1 text-xs text-slate-secondary">
                {{ scanProgress.scannedCount.toLocaleString('id-ID') }} dari
                {{ scanProgress.totalBusinesses.toLocaleString('id-ID') }} usaha telah diperiksa.
              </p>
            </div>
          </div>
          <div class="mt-5 h-3 overflow-hidden rounded-full bg-surface-variant">
            <div
              class="h-full rounded-full bg-bps-blue-primary transition-all duration-300"
              :style="{ width: scanProgress.percentage + '%' }"
            ></div>
          </div>
          <div class="mt-2 flex justify-between gap-3 text-xs font-bold text-slate-body">
            <span>{{ scanProgress.pendingCount.toLocaleString('id-ID') }} pasangan terdeteksi</span>
            <span class="font-mono text-bps-blue-primary">{{ scanProgress.percentage }}%</span>
          </div>
          <p class="mt-5 rounded-xl bg-ice-blue px-4 py-3 text-xs text-slate-secondary">
            Pemindaian diproses per 25 usaha agar tidak melewati batas waktu hosting. Jika koneksi terputus, klik Lanjutkan Pemindaian.
          </p>
        </div>
      </div>
    </Teleport>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue';
import http from '../api/http';
import { useModal } from '../composables/useModal';
import { useToast } from '../composables/useToast';

const modal = useModal();
const toast = useToast();

const viewMode = ref<'card' | 'table'>('table');
const duplicatePairs = ref<any[]>([]);
const currentIndex = ref(0);
const currentPage = ref(1);
const lastPage = ref(1);
const pageSize = ref(20);
const pendingCount = ref(0);
const processedCount = ref(0);
const totalCandidates = ref(0);
const loading = ref(false);
const scanning = ref(false);
const scanCursor = ref(0);
const scanProgress = ref({
  scannedCount: 0,
  totalBusinesses: 0,
  pendingCount: 0,
  percentage: 0,
});

// Filters
const searchQuery = ref('');
const scoreFilter = ref('');
const statusFilter = ref('PENDING');
let searchDebounceTimeout: any = null;

// Bulk Merge State
const showBulkMergeModal = ref(false);
const bulkMinimumScore = ref(80);
const bulkEligibleCount = ref(0);
const loadingBulkSummary = ref(false);
const bulkMerging = ref(false);
const bulkMergeCursor = ref(0);
const bulkMergeMergedTotal = ref(0);
const bulkMergeSkippedTotal = ref(0);
const bulkMergeRemaining = ref(0);
const bulkMergeInitialEligible = ref(0);

const bulkMergeProgressPercentage = computed(() => {
  if (bulkMergeInitialEligible.value === 0) return 0;
  const processed = bulkMergeMergedTotal.value + bulkMergeSkippedTotal.value;
  return Math.min(100, Math.round((processed / bulkMergeInitialEligible.value) * 100));
});

const currentPosition = computed(() => {
  if (totalCandidates.value === 0 || duplicatePairs.value.length === 0) {
    return 0;
  }

  return ((currentPage.value - 1) * pageSize.value) + currentIndex.value + 1;
});

const currentPair = computed(() => {
  return duplicatePairs.value[currentIndex.value] || null;
});

const sourceBiz = computed(() => {
  return currentPair.value?.source_business || currentPair.value?.sourceBusiness || currentPair.value?.business_a || null;
});

const candidateBiz = computed(() => {
  return currentPair.value?.candidate_business || currentPair.value?.candidateBusiness || currentPair.value?.business_b || null;
});

const similarityScore = computed(() => {
  const s = currentPair.value?.total_score ?? currentPair.value?.score ?? 0.94;
  return s > 1 ? Math.round(s) : Math.round(s * 100);
});

function getScoreBadgeClass(score: number | undefined) {
  const s = Number(score || 0);
  if (s >= 95) return 'bg-emerald-100 text-emerald-800 border border-emerald-300';
  if (s >= 80) return 'bg-soft-blue text-bps-blue-primary border border-primary-fixed-dim/50';
  if (s >= 70) return 'bg-amber-100 text-amber-800 border border-amber-300';
  return 'bg-slate-100 text-slate-700 border border-slate-300';
}

function getStatusBadgeClass(status: string | undefined) {
  switch (status) {
    case 'CONFIRMED_DUPLICATE':
    case 'MERGED':
      return 'bg-soft-green text-bps-green-success';
    case 'NOT_DUPLICATE':
      return 'bg-surface-variant text-slate-secondary';
    default:
      return 'bg-soft-orange text-secondary';
  }
}

function formatReason(reason: string) {
  switch (reason) {
    case 'SAME_SLS_CODE':
      return 'SLS Sama';
    case 'EXACT_NAME_MATCH':
    case 'IDENTICAL_NAME_AND_SLS':
      return 'Nama Identik';
    case 'CORE_BRAND_MATCH':
    case 'IDENTICAL_BRAND_AND_SLS':
      return 'Brand Sama';
    case 'SAME_OWNER_AND_SIMILAR_NAME':
      return 'Pemilik Sama';
    case 'HIGH_NAME_SIMILARITY':
      return 'Nama Mirip';
    case 'SAME_COORDINATES_PROXIMITY':
      return 'Jarak Dekat';
    case 'EXACT_NIB_MATCH':
      return 'NIB Sama';
    default:
      return reason.replace(/_/g, ' ');
  }
}

function onFilterChange() {
  clearTimeout(searchDebounceTimeout);
  searchDebounceTimeout = setTimeout(() => {
    loadDuplicates(1, 0);
  }, 300);
}

function resetFilters() {
  searchQuery.value = '';
  scoreFilter.value = '';
  statusFilter.value = 'PENDING';
  pageSize.value = 20;
  loadDuplicates(1, 0);
}

function openCardViewForPair(index: number) {
  currentIndex.value = index;
  viewMode.value = 'card';
}

async function loadPage(page: number) {
  await loadDuplicates(page, 0);
}

async function loadDuplicates(page = 1, targetIndex = 0) {
  loading.value = true;
  try {
    const params: any = {
      page,
      per_page: pageSize.value,
    };

    if (statusFilter.value) {
      params.status = statusFilter.value;
    }
    if (searchQuery.value.trim()) {
      params.q = searchQuery.value.trim();
    }

    if (scoreFilter.value === '100') {
      params.min_score = 100;
      params.max_score = 100;
    } else if (scoreFilter.value === '90-99') {
      params.min_score = 90;
      params.max_score = 99.99;
    } else if (scoreFilter.value === '80-89') {
      params.min_score = 80;
      params.max_score = 89.99;
    } else if (scoreFilter.value === '70-79') {
      params.min_score = 70;
      params.max_score = 79.99;
    } else if (scoreFilter.value === '60-69') {
      params.min_score = 60;
      params.max_score = 69.99;
    } else if (scoreFilter.value === 'lte-59') {
      params.min_score = 0;
      params.max_score = 59.99;
    } else if (scoreFilter.value === 'gte-80') {
      params.min_score = 80;
    }

    const res = await http.get('/duplicates', { params });
    if (res.data?.data) {
      duplicatePairs.value = res.data.data;
      currentPage.value = Number(res.data.meta?.current_page || page);
      lastPage.value = Number(res.data.meta?.last_page || 1);
      totalCandidates.value = Number(res.data.meta?.total || 0);
      pendingCount.value = Number(res.data.meta?.pending_count || 0);
      currentIndex.value = Math.min(Math.max(0, targetIndex), Math.max(0, duplicatePairs.value.length - 1));
      if (res.data.meta?.processed_count !== undefined) {
        processedCount.value = Number(res.data.meta.processed_count);
      }
    }
  } catch (err) {
    console.error('Error loading duplicates:', err);
  } finally {
    loading.value = false;
  }
}

async function openBulkMergeModal() {
  showBulkMergeModal.value = true;
  await fetchBulkSummary();
}

async function fetchBulkSummary() {
  loadingBulkSummary.value = true;
  try {
    const res = await http.get('/duplicates/bulk-summary', {
      params: { minimum_score: bulkMinimumScore.value },
    });
    if (res.data?.data) {
      bulkEligibleCount.value = Number(res.data.data.eligible_count || 0);
    }
  } catch (err: any) {
    console.error('Error fetching bulk summary:', err);
  } finally {
    loadingBulkSummary.value = false;
  }
}

async function startBulkMerge() {
  showBulkMergeModal.value = false;
  bulkMerging.value = true;
  bulkMergeCursor.value = 0;
  bulkMergeMergedTotal.value = 0;
  bulkMergeSkippedTotal.value = 0;
  bulkMergeInitialEligible.value = bulkEligibleCount.value;
  bulkMergeRemaining.value = bulkEligibleCount.value;

  try {
    while (true) {
      const res = await http.post('/duplicates/bulk-merge', {
        minimum_score: bulkMinimumScore.value,
        after_id: bulkMergeCursor.value,
        chunk_size: 10,
      });

      const data = res.data?.data;
      if (!data) break;

      bulkMergeMergedTotal.value += Number(data.merged_now || 0);
      bulkMergeSkippedTotal.value += Number(data.skipped_now || 0);
      bulkMergeRemaining.value = Number(data.remaining_count || 0);
      bulkMergeCursor.value = Number(data.next_cursor || bulkMergeCursor.value);

      if (data.complete || data.remaining_count === 0) {
        toast.success(`Penggabungan massal selesai! ${bulkMergeMergedTotal.value} data digabungkan, ${bulkMergeSkippedTotal.value} dilewati.`);
        await loadDuplicates(1, 0);
        break;
      }
    }
  } catch (err: any) {
    toast.error(err.response?.data?.message || 'Penggabungan massal terhenti karena kesalahan jaringan.');
    await loadDuplicates(currentPage.value, 0);
  } finally {
    bulkMerging.value = false;
  }
}

async function loadPreviousDuplicate() {
  if (currentIndex.value > 0) {
    currentIndex.value--;
    return;
  }

  if (currentPage.value > 1) {
    await loadDuplicates(currentPage.value - 1, pageSize.value - 1);
  }
}

async function loadNextDuplicate() {
  if (currentIndex.value < duplicatePairs.value.length - 1) {
    currentIndex.value++;
    return;
  }

  if (currentPage.value < lastPage.value) {
    await loadDuplicates(currentPage.value + 1, 0);
  }
}

async function runDuplicateScan() {
  scanning.value = true;
  try {
    while (true) {
      const res = await http.post('/duplicates/scan', {
        after_id: scanCursor.value,
        chunk_size: 25,
      });
      const progress = res.data?.data;

      scanCursor.value = Number(progress.next_cursor || scanCursor.value);
      scanProgress.value = {
        scannedCount: Number(progress.scanned_count || 0),
        totalBusinesses: Number(progress.total_businesses || 0),
        pendingCount: Number(progress.pending_count || 0),
        percentage: Number(progress.progress_percentage || 0),
      };

      if (progress.complete) {
        scanCursor.value = 0;
        toast.success(res.data?.message || 'Pemindaian duplikasi selesai.');
        await loadDuplicates(1, 0);
        break;
      }
    }
  } catch (err: any) {
    toast.error(err.response?.data?.message || 'Pemindaian terhenti. Progres tetap tersimpan; klik Lanjutkan Pemindaian untuk meneruskan.');
  } finally {
    scanning.value = false;
  }
}

async function mergeSpecificPair(pair: any) {
  const nameA = pair.source_business?.original_name || pair.sourceBusiness?.original_name || 'Data A';
  const nameB = pair.candidate_business?.original_name || pair.candidateBusiness?.original_name || 'Data B';

  const confirmed = await modal.confirm({
    title: 'Gabungkan Data Duplikat',
    message: `Apakah Anda yakin ingin menggabungkan "${nameB}" ke dalam data utama "${nameA}"? Riwayat perubahan akan dicatat dalam audit log.`,
    type: 'primary',
    icon: 'merge',
    confirmText: 'Ya, Gabungkan Data',
    cancelText: 'Batal',
  });

  if (confirmed) {
    try {
      await http.post(`/duplicates/${pair.id}/merge`, {
        target_id: pair.source_business_id,
      });
      toast.success('Data usaha berhasil digabungkan!');
      await loadDuplicates(currentPage.value, currentIndex.value);
    } catch (err: any) {
      toast.error(err.response?.data?.message || 'Gagal menggabungkan data duplikat.');
    }
  }
}

async function rejectSpecificPair(pair: any) {
  const confirmed = await modal.confirm({
    title: 'Abaikan Duplikasi',
    message: 'Tandai pasangan data ini sebagai bukan duplikat? Data tidak akan digabungkan.',
    type: 'warning',
    icon: 'check_circle',
    confirmText: 'Ya, Bukan Duplikat',
    cancelText: 'Batal',
  });

  if (confirmed) {
    try {
      await http.post(`/duplicates/${pair.id}/reject`);
      toast.info('Pasangan ditandai sebagai bukan duplikat.');
      await loadDuplicates(currentPage.value, currentIndex.value);
    } catch (err: any) {
      toast.error(err.response?.data?.message || 'Gagal memproses duplikat.');
    }
  }
}

async function mergeDuplicate() {
  if (!currentPair.value) return;
  await mergeSpecificPair(currentPair.value);
}

async function rejectDuplicate() {
  if (!currentPair.value) return;
  await rejectSpecificPair(currentPair.value);
}

onMounted(() => {
  loadDuplicates();
});
</script>
