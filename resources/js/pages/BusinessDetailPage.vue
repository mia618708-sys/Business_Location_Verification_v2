<template>
  <div class="space-y-6">
    <!-- Breadcrumb & Header -->
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
      <div>
        <nav class="flex items-center gap-2 text-label-meta font-sans text-slate-secondary mb-1">
          <router-link to="/businesses" class="inline-flex items-center gap-1 hover:text-bps-blue-primary transition-colors font-bold">
            <span class="material-symbols-outlined text-sm">arrow_back</span>
            <span>Kembali ke Data Usaha</span>
          </router-link>
          <span class="material-symbols-outlined text-sm">chevron_right</span>
          <span class="text-dark-navy font-bold">Detail Usaha &amp; Verifikasi</span>
        </nav>
        <h1 class="font-headline text-headline-lg font-extrabold text-dark-navy tracking-tight">
          {{ business?.original_name || 'Memuat Detail Usaha...' }}
        </h1>
      </div>

      <div class="flex items-center gap-2">
        <span
          v-if="hasMappedCoordinate(business)"
          class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full bg-soft-green text-bps-green-success border border-pastel-green text-xs font-bold uppercase tracking-wider"
        >
          <span class="material-symbols-outlined text-base">check_circle</span>
          <span>{{ locationStatusLabel(business?.location_status) }}</span>
        </span>
        <span
          v-else
          class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full bg-soft-orange text-bps-orange-secondary border border-pastel-orange text-xs font-bold uppercase tracking-wider"
        >
          <span class="material-symbols-outlined text-base">location_off</span>
          <span>{{ locationStatusLabel(business?.location_status) }}</span>
        </span>
      </div>
    </div>

    <!-- Loading State -->
    <div v-if="loading" class="bg-surface-white border border-border-default rounded-2xl p-12 text-center">
      <span class="material-symbols-outlined text-4xl text-bps-blue-primary animate-spin">progress_activity</span>
      <p class="mt-3 text-body-semibold text-slate-secondary">Memuat data verifikasi usaha...</p>
    </div>

    <!-- 2-Column Slicing Layout (7 : 5) -->
    <div v-else class="grid grid-cols-1 xl:grid-cols-12 gap-6">
      <!-- LEFT COLUMN: Business Meta & SLS Hierarchy (Span 7) -->
      <div class="xl:col-span-7 space-y-6">
        <!-- Business Info Card -->
        <div class="bg-surface-white border border-border-default rounded-2xl p-6 elevation-sm">
          <h2 class="font-headline text-headline-md font-bold text-dark-navy mb-5 flex items-center gap-2 border-b border-border-default pb-3">
            <span class="material-symbols-outlined text-bps-blue-primary">store</span>
            Data Master &amp; Profil Usaha
          </h2>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-y-4 gap-x-6">
            <div>
              <p class="font-sans text-label-meta text-slate-secondary uppercase mb-1 font-bold">Nama Usaha (Original SBR)</p>
              <p class="font-sans text-body-semibold text-dark-navy">{{ business?.original_name }}</p>
            </div>
            <div>
              <p class="font-sans text-label-meta text-slate-secondary uppercase mb-1 font-bold">Nama Normalisasi</p>
              <p class="font-sans text-body-regular text-slate-body">{{ business?.normalized_name || '-' }}</p>
            </div>

            <div class="sm:col-span-2">
              <p class="font-sans text-label-meta text-slate-secondary uppercase mb-1 font-bold">Alamat Usaha Terverifikasi</p>
              <div
                class="rounded-xl border p-3"
                :class="business?.validation_status === 'VALID' && business?.verified_address
                  ? 'border-pastel-green bg-soft-green/50'
                  : 'border-border-default bg-ice-blue'"
              >
                <p class="font-sans text-body-regular text-slate-body">
                  {{ verifiedAddressText(business) }}
                </p>
                <p
                  v-if="business?.validation_status === 'VALID' && (business?.verified_street || business?.verified_lane)"
                  class="mt-2 text-xs text-slate-secondary"
                  :aria-label="verifiedAddressLocationLine(business.verified_street, business.verified_lane)"
                >
                  <span v-if="business.verified_street">
                    JALAN: <strong class="font-semibold text-dark-navy">{{ business.verified_street }}</strong>
                  </span>
                  <span v-if="business.verified_street && business.verified_lane">, </span>
                  <span v-if="business.verified_lane">
                    LRG: <strong class="font-semibold text-dark-navy">{{ business.verified_lane }}</strong>
                  </span>
                </p>
                <p v-if="business?.verified_address_provenance" class="mt-2 text-[11px] text-slate-secondary">
                  Diverifikasi oleh {{ business.verified_address_provenance.verified_by?.name || 'petugas' }}
                  · Sumber {{ business.verified_address_provenance.source_label || business.verified_address_provenance.source }}
                </p>
              </div>
            </div>

            <div>
              <p class="font-sans text-label-meta text-slate-secondary uppercase mb-1 font-bold">Akurasi / Confidence Score</p>
              <div class="flex flex-wrap items-center gap-2">
                <ConfidencePopover
                  :value="business?.location_confidence"
                  :explanation="business?.confidence_explanation"
                  :provenance="business?.location_provenance"
                />
                <span class="text-xs text-slate-secondary">
                  Sumber: {{ business?.location_provenance?.provider_label || 'Belum tersedia' }}
                </span>
              </div>
            </div>

            <div>
              <p class="font-sans text-label-meta text-slate-secondary uppercase mb-1 font-bold">Terakhir Diperbarui</p>
              <p class="font-mono text-xs text-slate-body">{{ business?.updated_at || 'Belum tersedia' }}</p>
            </div>
          </div>
        </div>

        <!-- 16-Digit SLS Hierarchy Breakdown Card -->
        <div class="bg-surface-white border border-border-default rounded-2xl p-6 elevation-sm">
          <h2 class="font-headline text-headline-sm font-bold text-dark-navy mb-4 flex items-center gap-2">
            <span class="material-symbols-outlined text-bps-blue-primary">account_tree</span>
            Hierarki Struktur Wilayah SLS (16-Digit BPS)
          </h2>

          <div class="bg-ice-blue border border-border-default rounded-xl p-4 space-y-3">
            <div class="flex items-center justify-between">
              <span class="font-sans text-xs font-bold text-slate-secondary">Kode Lengkap:</span>
              <span class="font-mono text-xs font-bold text-bps-blue-primary bg-surface-white px-2.5 py-1 rounded-lg border border-border-default">
                {{ business?.sls_code || 'Belum tersedia' }}
              </span>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 pt-2 text-center">
              <div class="bg-surface-white p-2.5 rounded-xl border border-border-default">
                <span class="block font-mono text-[10px] text-slate-secondary">Provinsi (72)</span>
                <span class="font-sans text-xs font-bold text-dark-navy">{{ business?.sls?.province_name || 'Belum tersedia' }}</span>
              </div>
              <div class="bg-surface-white p-2.5 rounded-xl border border-border-default">
                <span class="block font-mono text-[10px] text-slate-secondary">Kab/Kota (71)</span>
                <span class="font-sans text-xs font-bold text-dark-navy">{{ business?.sls?.city_name || 'Belum tersedia' }}</span>
              </div>
              <div class="bg-surface-white p-2.5 rounded-xl border border-border-default">
                <span class="block font-mono text-[10px] text-slate-secondary">Kecamatan</span>
                <span class="font-sans text-xs font-bold text-dark-navy">{{ detectedKecamatan }}</span>
              </div>
              <div class="bg-surface-white p-2.5 rounded-xl border border-border-default">
                <span class="block font-mono text-[10px] text-slate-secondary">Kelurahan</span>
                <span class="font-sans text-xs font-bold text-dark-navy">{{ detectedKelurahan }}</span>
              </div>
            </div>
          </div>
        </div>

        <div class="bg-surface-white border border-border-default rounded-2xl p-6 elevation-sm">
          <h2 class="font-headline text-headline-sm font-bold text-dark-navy mb-4 flex items-center gap-2">
            <span class="material-symbols-outlined text-bps-blue-primary">source</span>
            Riwayat Hasil Pencarian
          </h2>

          <div v-if="business?.candidates?.length" class="space-y-3">
            <article
              v-for="candidate in business.candidates"
              :key="candidate.id"
              class="rounded-xl border p-3"
              :class="candidate.is_selected ? 'border-bps-green-success bg-soft-green/40' : 'border-border-default bg-ice-blue/40'"
            >
              <div class="flex flex-wrap items-start justify-between gap-2">
                <div>
                  <p class="font-sans text-xs font-bold text-dark-navy">{{ candidate.title || 'Hasil tanpa judul' }}</p>
                  <p class="mt-0.5 text-[11px] text-slate-secondary">
                    {{ candidate.provenance?.provider_label || 'Sumber tidak terdaftar' }}
                    <span v-if="candidate.provenance?.keyword_type"> · {{ candidate.provenance.keyword_type }}</span>
                  </p>
                </div>
                <span class="rounded-full bg-surface-white px-2 py-0.5 font-mono text-[11px] font-bold text-bps-blue-primary">
                  {{ confidenceText(candidate.score) }}
                </span>
              </div>
              <p class="mt-2 text-[11px] text-slate-body">Query: {{ candidate.provenance?.query || 'Tidak tersedia' }}</p>
              <p class="mt-1 font-mono text-[11px] text-slate-secondary">
                {{ candidate.latitude !== null && candidate.longitude !== null
                  ? `${Number(candidate.latitude).toFixed(6)}, ${Number(candidate.longitude).toFixed(6)}`
                  : 'Koordinat tidak ditemukan' }}
              </p>
              <a
                v-if="candidate.provenance?.source_url"
                :href="candidate.provenance.source_url"
                target="_blank"
                rel="noopener noreferrer"
                class="mt-2 inline-flex items-center gap-1 text-[11px] font-bold text-bps-blue-primary hover:underline"
              >
                Buka sumber
                <span class="material-symbols-outlined text-xs" aria-hidden="true">open_in_new</span>
              </a>
            </article>
          </div>
          <p v-else class="text-xs text-slate-secondary">Belum ada hasil pencarian tersimpan.</p>
        </div>
      </div>

      <!-- RIGHT COLUMN: Map Canvas & Field Verification (Span 5) -->
      <div class="xl:col-span-5 space-y-6">
        <!-- Direct Google Maps Location Button -->
        <a
          v-if="gmapsLocationUrl"
          :href="gmapsLocationUrl"
          target="_blank"
          rel="noopener noreferrer"
          class="w-full bg-bps-green-success hover:bg-bps-green-success/90 text-white font-headline text-body-semibold py-3.5 px-4 rounded-2xl shadow-sm transition-all flex items-center justify-center gap-2 group"
        >
          <span class="material-symbols-outlined text-xl transition-transform group-hover:scale-110">location_on</span>
          <span>Buka Titik Lokasi di Google Maps &nearr;</span>
        </a>

        <!-- Interactive Leaflet OpenStreetMap Canvas -->
        <div class="bg-surface-white border border-border-default rounded-2xl overflow-hidden elevation-sm">
          <div class="p-3.5 border-b border-border-default bg-ice-blue flex justify-between items-center">
            <span class="font-sans text-body-semibold text-dark-navy flex items-center gap-1.5">
              <span class="material-symbols-outlined text-base text-bps-blue-primary">map</span>
              Pratinjau Koordinat Spasial
            </span>
            <div v-if="hasMappedCoordinate(business)" class="font-mono text-xs text-bps-blue-primary bg-surface-white px-2.5 py-1 rounded-lg border border-border-default font-bold">
              {{ Number(business.latitude).toFixed(5) }}, {{ Number(business.longitude).toFixed(5) }}
            </div>
          </div>

          <!-- Map DOM Container -->
          <div v-if="hasMappedCoordinate(business)" id="detail-leaflet-map" class="w-full h-72 z-10"></div>
          <div v-else class="flex h-48 flex-col items-center justify-center gap-2 text-slate-secondary">
            <span class="material-symbols-outlined text-3xl" aria-hidden="true">location_off</span>
            <span class="text-xs font-semibold">Koordinat tidak ditemukan</span>
          </div>
        </div>

        <!-- Field Verification Form Card -->
        <div class="bg-surface-white border border-border-default rounded-2xl p-6 elevation-sm">
          <div class="flex items-center justify-between mb-4 border-b border-border-default pb-3">
            <h3 class="font-headline text-headline-sm font-bold text-dark-navy flex items-center gap-2">
              <span class="material-symbols-outlined text-bps-blue-primary">fact_check</span>
              Panel Verifikasi Lapangan
            </h3>
            <span
              class="px-2.5 py-0.5 rounded-full text-xs font-bold uppercase tracking-wider transition-colors"
              :class="{
                'bg-slate-100 text-slate-700 border border-slate-200': verifStatus === 'DRAFT',
                'bg-emerald-100 text-emerald-800 border border-emerald-300': verifStatus === 'VALID',
                'bg-rose-100 text-rose-800 border border-rose-300': verifStatus === 'INVALID',
                'bg-amber-100 text-amber-800 border border-amber-300': verifStatus === 'CLOSED_PERMANENTLY',
                'bg-violet-100 text-violet-800 border border-violet-300': verifStatus === 'AMBIGUOUS',
              }"
            >
              {{ verifStatus === 'CLOSED_PERMANENTLY' ? 'TUTUP PERMANEN' : verifStatus }}
            </span>
          </div>

          <!-- 5-Option Status Selector Grid -->
          <div class="grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-5 gap-2.5 mb-3" role="group" aria-label="Status verifikasi lapangan">
            <!-- DRAFT -->
            <button
              type="button"
              @click="verifStatus = 'DRAFT'"
              :aria-pressed="verifStatus === 'DRAFT'"
              class="group relative flex flex-col items-center justify-center p-3 border-2 rounded-xl transition-all duration-150 text-center min-h-[86px] cursor-pointer"
              :class="verifStatus === 'DRAFT'
                ? 'border-slate-500 bg-slate-50 text-slate-800 ring-2 ring-slate-400/20 font-bold shadow-xs'
                : 'border-border-default bg-surface-white text-slate-secondary hover:border-slate-300 hover:bg-slate-50/60'"
            >
              <span
                class="material-symbols-outlined text-2xl mb-1 transition-transform group-hover:scale-110"
                :class="verifStatus === 'DRAFT' ? 'text-slate-700' : 'text-slate-400'"
              >
                edit_note
              </span>
              <span class="text-xs leading-tight">Draft</span>
              <span class="text-[10px] text-slate-400 font-normal mt-0.5">Menunggu</span>
            </button>

            <!-- VALID -->
            <button
              type="button"
              @click="verifStatus = 'VALID'"
              :aria-pressed="verifStatus === 'VALID'"
              class="group relative flex flex-col items-center justify-center p-3 border-2 rounded-xl transition-all duration-150 text-center min-h-[86px] cursor-pointer"
              :class="verifStatus === 'VALID'
                ? 'border-emerald-600 bg-emerald-50 text-emerald-800 ring-2 ring-emerald-500/25 font-bold shadow-xs'
                : 'border-border-default bg-surface-white text-slate-secondary hover:border-emerald-300 hover:bg-emerald-50/40 hover:text-emerald-700'"
            >
              <span
                class="material-symbols-outlined text-2xl mb-1 transition-transform group-hover:scale-110"
                :class="verifStatus === 'VALID' ? 'text-emerald-600' : 'text-slate-400'"
              >
                check_circle
              </span>
              <span class="text-xs leading-tight">Sesuai / Valid</span>
              <span class="text-[10px] font-normal mt-0.5" :class="verifStatus === 'VALID' ? 'text-emerald-600' : 'text-slate-400'">Terverifikasi</span>
            </button>

            <!-- INVALID -->
            <button
              type="button"
              @click="verifStatus = 'INVALID'"
              :aria-pressed="verifStatus === 'INVALID'"
              class="group relative flex flex-col items-center justify-center p-3 border-2 rounded-xl transition-all duration-150 text-center min-h-[86px] cursor-pointer"
              :class="verifStatus === 'INVALID'
                ? 'border-rose-600 bg-rose-50 text-rose-800 ring-2 ring-rose-500/25 font-bold shadow-xs'
                : 'border-border-default bg-surface-white text-slate-secondary hover:border-rose-300 hover:bg-rose-50/40 hover:text-rose-700'"
            >
              <span
                class="material-symbols-outlined text-2xl mb-1 transition-transform group-hover:scale-110"
                :class="verifStatus === 'INVALID' ? 'text-rose-600' : 'text-slate-400'"
              >
                cancel
              </span>
              <span class="text-xs leading-tight">Tidak Valid</span>
              <span class="text-[10px] font-normal mt-0.5" :class="verifStatus === 'INVALID' ? 'text-rose-600' : 'text-slate-400'">Ditolak</span>
            </button>

            <!-- CLOSED_PERMANENTLY -->
            <button
              type="button"
              @click="verifStatus = 'CLOSED_PERMANENTLY'"
              :aria-pressed="verifStatus === 'CLOSED_PERMANENTLY'"
              class="group relative flex flex-col items-center justify-center p-3 border-2 rounded-xl transition-all duration-150 text-center min-h-[86px] cursor-pointer"
              :class="verifStatus === 'CLOSED_PERMANENTLY'
                ? 'border-amber-600 bg-amber-50 text-amber-900 ring-2 ring-amber-500/25 font-bold shadow-xs'
                : 'border-border-default bg-surface-white text-slate-secondary hover:border-amber-300 hover:bg-amber-50/40 hover:text-amber-800'"
            >
              <span
                class="material-symbols-outlined text-2xl mb-1 transition-transform group-hover:scale-110"
                :class="verifStatus === 'CLOSED_PERMANENTLY' ? 'text-amber-600' : 'text-slate-400'"
              >
                domain_disabled
              </span>
              <span class="text-xs leading-tight">Toko Tutup</span>
              <span class="text-[10px] font-normal mt-0.5" :class="verifStatus === 'CLOSED_PERMANENTLY' ? 'text-amber-700' : 'text-slate-400'">Permanen</span>
            </button>

            <!-- AMBIGUOUS -->
            <button
              type="button"
              @click="verifStatus = 'AMBIGUOUS'"
              :aria-pressed="verifStatus === 'AMBIGUOUS'"
              class="col-span-2 sm:col-span-1 xl:col-span-1 group relative flex flex-col items-center justify-center p-3 border-2 rounded-xl transition-all duration-150 text-center min-h-[86px] cursor-pointer"
              :class="verifStatus === 'AMBIGUOUS'
                ? 'border-violet-600 bg-violet-50 text-violet-900 ring-2 ring-violet-500/25 font-bold shadow-xs'
                : 'border-border-default bg-surface-white text-slate-secondary hover:border-violet-300 hover:bg-violet-50/40 hover:text-violet-800'"
            >
              <span
                class="material-symbols-outlined text-2xl mb-1 transition-transform group-hover:scale-110"
                :class="verifStatus === 'AMBIGUOUS' ? 'text-violet-600' : 'text-slate-400'"
              >
                help
              </span>
              <span class="text-xs leading-tight">Ambigu</span>
              <span class="text-[10px] font-normal mt-0.5" :class="verifStatus === 'AMBIGUOUS' ? 'text-violet-600' : 'text-slate-400'">Perlu Cek</span>
            </button>
          </div>

          <!-- Dynamic Status Guidance Banner -->
          <div
            class="mb-4 p-3 rounded-xl border text-xs flex items-start gap-2.5 transition-all"
            :class="{
              'bg-slate-50 border-slate-200 text-slate-700': verifStatus === 'DRAFT',
              'bg-emerald-50/90 border-emerald-200 text-emerald-900': verifStatus === 'VALID',
              'bg-rose-50/90 border-rose-200 text-rose-900': verifStatus === 'INVALID',
              'bg-amber-50/90 border-amber-200 text-amber-900': verifStatus === 'CLOSED_PERMANENTLY',
              'bg-violet-50/90 border-violet-200 text-violet-900': verifStatus === 'AMBIGUOUS',
            }"
          >
            <span class="material-symbols-outlined text-base shrink-0 mt-0.5" :class="{
              'text-slate-500': verifStatus === 'DRAFT',
              'text-emerald-600': verifStatus === 'VALID',
              'text-rose-600': verifStatus === 'INVALID',
              'text-amber-600': verifStatus === 'CLOSED_PERMANENTLY',
              'text-violet-600': verifStatus === 'AMBIGUOUS',
            }">
              {{
                verifStatus === 'VALID' ? 'verified' :
                verifStatus === 'INVALID' ? 'cancel' :
                verifStatus === 'CLOSED_PERMANENTLY' ? 'warning' :
                verifStatus === 'AMBIGUOUS' ? 'help' : 'info'
              }}
            </span>
            <div class="leading-relaxed">
              <span v-if="verifStatus === 'VALID'">
                <strong>Status Valid:</strong> Pastikan alamat lengkap hasil verifikasi terisi benar sebelum menyimpan.
              </span>
              <span v-else-if="verifStatus === 'CLOSED_PERMANENTLY'">
                <strong>Status Tutup Permanen:</strong> Usaha terkonfirmasi berhenti/tutup permanen. <strong>Catatan lapangan wajib diisi</strong>.
              </span>
              <span v-else-if="verifStatus === 'AMBIGUOUS'">
                <strong>Status Ambigu:</strong> Terdapat keraguan identitas/lokasi. <strong>Catatan lapangan wajib diisi</strong> untuk penelusuran lebih lanjut.
              </span>
              <span v-else-if="verifStatus === 'INVALID'">
                <strong>Status Tidak Valid:</strong> Titik koordinat atau data tempat tidak cocok dengan usaha sasaran.
              </span>
              <span v-else>
                <strong>Status Draft:</strong> Usaha belum diverifikasi final. Pilih status yang sesuai setelah verifikasi lapangan.
              </span>
            </div>
          </div>

          <!-- Verified Address Box -->
          <div class="mb-4 space-y-3 rounded-xl border border-border-default bg-ice-blue/40 p-4">
            <div>
              <div class="flex items-center justify-between mb-1.5">
                <label for="verified-address" class="font-sans text-label-meta text-slate-secondary uppercase font-bold flex items-center gap-1.5">
                  <span class="material-symbols-outlined text-sm text-bps-blue-primary">location_on</span>
                  Alamat Lengkap Hasil Verifikasi
                  <span v-if="verifStatus === 'VALID'" class="text-error font-extrabold">*</span>
                </label>
                <span v-if="verifStatus === 'VALID'" class="text-[10px] bg-emerald-100 text-emerald-800 font-bold px-2 py-0.5 rounded-md border border-emerald-200">
                  Wajib untuk Valid
                </span>
              </div>
              <textarea
                id="verified-address"
                v-model="verifiedAddress"
                rows="3"
                :aria-required="verifStatus === 'VALID'"
                placeholder="Alamat lengkap usaha hasil verifikasi lapangan..."
                class="w-full bg-surface-white border border-border-default rounded-xl p-3 text-dark-navy focus:outline-none focus:ring-2 focus:ring-bps-blue-primary/20 focus:border-bps-blue-primary transition-all resize-none text-xs leading-relaxed"
              ></textarea>
              <p class="mt-1 text-[11px] text-slate-secondary flex items-center gap-1">
                <span class="material-symbols-outlined text-xs text-slate-400">info</span>
                Prefill dari {{ business?.candidate_address?.provider_label || 'hasil pencarian' }} — periksa &amp; koreksi bila perlu.
              </p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1 border-t border-border-default/60">
              <div>
                <label for="verified-street" class="block font-sans text-label-meta text-slate-secondary mb-1.5 uppercase font-bold flex items-center gap-1">
                  <span class="material-symbols-outlined text-xs text-slate-400">signpost</span>
                  Nama Jalan (Jika Ada)
                </label>
                <input
                  id="verified-street"
                  v-model="verifiedStreet"
                  type="text"
                  maxlength="255"
                  placeholder="Contoh: Jl. DR. Suharso No.29"
                  class="w-full bg-surface-white border border-border-default rounded-xl p-2.5 text-xs text-dark-navy focus:outline-none focus:ring-2 focus:ring-bps-blue-primary/20 focus:border-bps-blue-primary"
                />
              </div>
              <div>
                <label for="verified-lane" class="block font-sans text-label-meta text-slate-secondary mb-1.5 uppercase font-bold flex items-center gap-1">
                  <span class="material-symbols-outlined text-xs text-slate-400">alt_route</span>
                  Nama Lorong/Gang (Jika Ada)
                </label>
                <input
                  id="verified-lane"
                  v-model="verifiedLane"
                  type="text"
                  maxlength="255"
                  placeholder="Contoh: Lrg. Bakso"
                  class="w-full bg-surface-white border border-border-default rounded-xl p-2.5 text-xs text-dark-navy focus:outline-none focus:ring-2 focus:ring-bps-blue-primary/20 focus:border-bps-blue-primary"
                />
              </div>
            </div>
          </div>

          <!-- Notes Section -->
          <div class="mb-5">
            <div class="flex items-center justify-between mb-1.5">
              <label for="verification-note" class="font-sans text-label-meta text-slate-secondary uppercase font-bold flex items-center gap-1.5">
                <span class="material-symbols-outlined text-sm text-bps-blue-primary">notes</span>
                Catatan Lapangan
                <span v-if="requiresVerificationNote" class="text-error font-extrabold">*</span>
              </label>
              <span v-if="requiresVerificationNote" class="text-[10px] bg-amber-100 text-amber-800 font-bold px-2 py-0.5 rounded-md border border-amber-200">
                Wajib Diisi
              </span>
              <span v-else class="text-[10px] text-slate-400">
                Opsional
              </span>
            </div>
            <textarea
              id="verification-note"
              v-model="verifNotes"
              rows="3"
              maxlength="1000"
              :aria-required="requiresVerificationNote"
              :placeholder="verificationNotePlaceholder"
              class="w-full bg-main-background border rounded-xl p-3 text-dark-navy focus:outline-none focus:ring-2 focus:ring-bps-blue-primary/20 focus:border-bps-blue-primary transition-all resize-none text-xs leading-relaxed"
              :class="requiresVerificationNote && !verifNotes.trim() ? 'border-amber-300 bg-amber-50/20' : 'border-border-default'"
            ></textarea>
          </div>

          <!-- Action Button -->
          <div>
            <button
              type="button"
              @click="saveVerification"
              :disabled="saving"
              class="w-full py-3 px-4 bg-gradient-to-r from-bps-blue-primary to-bps-blue-hover hover:from-bps-blue-hover hover:to-bps-blue-primary text-white rounded-xl font-sans text-body-semibold transition-all shadow-sm hover:shadow-md active:scale-[0.99] disabled:opacity-50 flex items-center justify-center gap-2 cursor-pointer"
            >
              <span v-if="saving" class="material-symbols-outlined text-lg animate-spin">progress_activity</span>
              <span v-else class="material-symbols-outlined text-lg">save</span>
              <span>{{ saving ? 'Menyimpan Verifikasi...' : 'Simpan Status Verifikasi' }}</span>
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted, onUnmounted, nextTick } from 'vue';
import { useRoute } from 'vue-router';
import http from '../api/http';
import { useToast } from '../composables/useToast';
import ConfidencePopover from '../components/ConfidencePopover.vue';
import {
  businessGoogleMapsUrl,
  confidenceText,
  hasMappedCoordinate,
  locationStatusLabel,
  type ValidationStatus,
  verifiedAddressLocationLine,
  verifiedAddressText,
} from '../utils/businessPresentation';
import L from 'leaflet';

const route = useRoute();
const toast = useToast();
const business = ref<any>(null);
const loading = ref(true);
const saving = ref(false);
const verifStatus = ref<ValidationStatus>('DRAFT');
const verifNotes = ref('');
const verifiedAddress = ref('');
const verifiedStreet = ref('');
const verifiedLane = ref('');

const requiresVerificationNote = computed(() => (
  verifStatus.value === 'CLOSED_PERMANENTLY' || verifStatus.value === 'AMBIGUOUS'
));

const verificationNotePlaceholder = computed(() => {
  if (verifStatus.value === 'CLOSED_PERMANENTLY') {
    return 'Jelaskan bukti/kondisi penutupan usaha (misal: bangunan kosong, plang dilepas, kegiatan usaha sudah berhenti)...';
  }
  if (verifStatus.value === 'AMBIGUOUS') {
    return 'Jelaskan sumber keraguan/ambiguitas (misal: ada beberapa usaha serupa di lokasi yang sama, nama mirip tapi beda pemilik)...';
  }
  return 'Contoh: Usaha telah diverifikasi langsung di lapangan, papan nama dan aktivitas sesuai...';
});

let mapInstance: L.Map | null = null;

const gmapsLocationUrl = computed(() => {
  return businessGoogleMapsUrl(business.value);
});

const detectedKecamatan = computed(() => {
  return business.value?.sls?.district_name || 'Belum tersedia';
});

const detectedKelurahan = computed(() => {
  return business.value?.sls?.village_name || 'Belum tersedia';
});

function initMap(lat: number, lng: number, title: string) {
  const container = document.getElementById('detail-leaflet-map');
  if (!container) return;

  if (mapInstance) {
    mapInstance.remove();
    mapInstance = null;
  }

  mapInstance = L.map(container).setView([lat, lng], 16);

  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '&copy; OpenStreetMap contributors',
    maxZoom: 19,
  }).addTo(mapInstance);

  const customIcon = L.divIcon({
    className: 'custom-div-icon',
    html: `
      <div style="background-color: #0093DD; width: 34px; height: 34px; border-radius: 50%; border: 3px solid white; box-shadow: 0 4px 6px rgba(0,0,0,0.3); display: flex; align-items: center; justify-content: center; color: white;">
        <span class="material-symbols-outlined" style="font-size: 18px;">store</span>
      </div>
    `,
    iconSize: [34, 34],
    iconAnchor: [17, 17],
  });

  L.marker([lat, lng], { icon: customIcon })
    .addTo(mapInstance)
    .bindPopup(`<b>${title}</b><br><span style="font-size: 11px;">${lat.toFixed(5)}, ${lng.toFixed(5)}</span>`)
    .openPopup();

  setTimeout(() => {
    mapInstance?.invalidateSize();
  }, 200);
}

async function loadBusinessDetail() {
  loading.value = true;
  try {
    const res = await http.get(`/businesses/${route.params.id}`);
    if (res.data?.data) {
      business.value = res.data.data;
      verifStatus.value = business.value.validation_status || 'DRAFT';
      const addressPrefill = business.value.address_verification_prefill || {};
      verifiedAddress.value = addressPrefill.address || '';
      verifiedStreet.value = addressPrefill.street || '';
      verifiedLane.value = addressPrefill.lane || '';
    }
  } catch (err) {
    console.error('Error loading business detail:', err);
  } finally {
    loading.value = false;
  }

  await nextTick();
  setTimeout(() => {
    if (hasMappedCoordinate(business.value)) {
      const lat = Number(business.value.latitude);
      const lng = Number(business.value.longitude);
      initMap(lat, lng, business.value.original_name);
    }
  }, 100);
}

async function saveVerification() {
  if (verifStatus.value === 'VALID' && !verifiedAddress.value.trim()) {
    toast.error('Alamat lengkap wajib diisi sebelum status ditetapkan Valid.');
    return;
  }

  if (requiresVerificationNote.value && !verifNotes.value.trim()) {
    toast.error('Catatan lapangan wajib diisi untuk status Toko Tutup Permanen atau Ambigu.');
    return;
  }

  saving.value = true;
  try {
    await http.post(`/businesses/${route.params.id}/verify`, {
      status: verifStatus.value,
      note: verifNotes.value,
      candidate_id: business.value?.candidate_address?.candidate_id || null,
      verified_address: verifiedAddress.value,
      verified_street: verifiedStreet.value,
      verified_lane: verifiedLane.value,
    });
    toast.success('Status verifikasi lapangan berhasil disimpan.');
    await loadBusinessDetail();
  } catch (err: any) {
    toast.error(err.response?.data?.errors?.note?.[0] || err.response?.data?.message || 'Gagal menyimpan status verifikasi.');
  } finally {
    saving.value = false;
  }
}

onMounted(() => {
  loadBusinessDetail();
});

onUnmounted(() => {
  if (mapInstance) {
    mapInstance.remove();
    mapInstance = null;
  }
});
</script>
