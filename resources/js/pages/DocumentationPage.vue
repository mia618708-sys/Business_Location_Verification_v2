<template>
  <div class="mx-auto max-w-7xl space-y-6">
    <header class="overflow-hidden rounded-2xl border border-border-default bg-surface-white elevation-sm">
      <div class="grid gap-6 p-5 sm:p-7 lg:grid-cols-[minmax(0,1fr)_auto] lg:items-end">
        <div class="max-w-3xl">
          <div class="mb-3 inline-flex items-center gap-2 rounded-full border border-pastel-blue bg-ice-blue px-3 py-1 text-[11px] font-bold uppercase tracking-wider text-bps-blue-primary">
            <span class="material-symbols-outlined text-base" aria-hidden="true">menu_book</span>
            Panduan Operasional
          </div>
          <h1 class="font-headline text-headline-lg font-extrabold tracking-tight text-dark-navy">
            Dokumentasi Scraping &amp; Verifikasi Data Usaha
          </h1>
          <p class="mt-2 max-w-2xl font-sans text-body-regular leading-relaxed text-slate-secondary">
            Panduan lengkap untuk memasang extension, menjalankan pencarian lokasi, memahami hasil scraping,
            dan mengesahkan data melalui verifikasi lapangan.
          </p>
        </div>

        <div class="flex flex-wrap gap-2.5" aria-label="Akses cepat dokumentasi">
          <router-link
            to="/scraper-assistant"
            class="inline-flex min-h-11 items-center gap-2 rounded-xl bg-bps-blue-primary px-4 py-2.5 text-xs font-bold text-white transition-colors hover:bg-bps-blue-hover focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-bps-blue-primary active:translate-y-px"
          >
            <span class="material-symbols-outlined text-lg" aria-hidden="true">travel_explore</span>
            Buka Scraper Bridge
          </router-link>
          <button
            type="button"
            :disabled="downloadingExtension"
            :aria-busy="downloadingExtension"
            class="inline-flex min-h-11 items-center gap-2 rounded-xl border border-border-default bg-surface-white px-4 py-2.5 text-xs font-bold text-dark-navy transition-colors hover:bg-ice-blue focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-bps-blue-primary active:translate-y-px disabled:cursor-wait disabled:opacity-60"
            @click="downloadExtension"
          >
            <span class="material-symbols-outlined text-lg text-bps-blue-primary" :class="{ 'animate-spin': downloadingExtension }" aria-hidden="true">{{ downloadingExtension ? 'progress_activity' : 'download' }}</span>
            {{ downloadingExtension ? 'Mengunduh...' : 'Unduh Extension' }}
          </button>
        </div>
      </div>

      <div class="border-t border-border-default bg-ice-blue/60 px-5 py-3 sm:px-7">
        <p class="flex items-start gap-2 text-xs leading-relaxed text-slate-body">
          <span class="material-symbols-outlined mt-0.5 text-base text-bps-blue-primary" aria-hidden="true">info</span>
          <span>
            Semua hasil scraping adalah <strong>kandidat</strong>. Status awal tetap <strong>DRAFT</strong> dan harus diperiksa petugas sebelum menjadi data terverifikasi.
          </span>
        </p>
      </div>
    </header>

    <div class="grid items-start gap-6 lg:grid-cols-[260px_minmax(0,1fr)]">
      <aside class="lg:sticky lg:top-24">
        <nav aria-label="Daftar isi dokumentasi" class="rounded-2xl border border-border-default bg-surface-white p-4 elevation-sm">
          <p class="mb-3 px-2 text-[11px] font-bold uppercase tracking-wider text-slate-secondary">Daftar Isi</p>
          <ol class="space-y-1">
            <li v-for="(item, index) in tableOfContents" :key="item.id">
              <a
                :href="`#${item.id}`"
                class="group flex min-h-10 items-center gap-3 rounded-lg px-2.5 py-2 text-xs text-slate-body transition-colors hover:bg-ice-blue hover:text-bps-blue-primary focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-bps-blue-primary"
              >
                <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-md bg-ice-blue font-mono text-[10px] font-bold text-bps-blue-primary group-hover:bg-pastel-blue">
                  {{ String(index + 1).padStart(2, '0') }}
                </span>
                <span class="font-semibold leading-snug">{{ item.label }}</span>
              </a>
            </li>
          </ol>
        </nav>
      </aside>

      <article class="overflow-hidden rounded-2xl border border-border-default bg-surface-white elevation-sm">
        <section id="alur-sistem" aria-labelledby="alur-sistem-title" class="scroll-mt-24 p-5 sm:p-7">
          <SectionHeading
            heading-id="alur-sistem-title"
            number="01"
            icon="account_tree"
            title="Gambaran Alur Sistem"
            description="Data bergerak melalui tahapan yang terpisah agar hasil pencarian tidak langsung dianggap benar."
          />

          <ol class="mt-6 grid gap-3 sm:grid-cols-2 xl:grid-cols-5" aria-label="Tahapan pengolahan data usaha">
            <li v-for="(step, index) in pipelineSteps" :key="step.title" class="relative rounded-xl border border-border-default bg-main-background p-4">
              <span class="font-mono text-[10px] font-bold text-bps-blue-primary">TAHAP {{ index + 1 }}</span>
              <h3 class="mt-2 text-sm font-bold text-dark-navy">{{ step.title }}</h3>
              <p class="mt-1 text-xs leading-relaxed text-slate-secondary">{{ step.description }}</p>
            </li>
          </ol>

          <div class="mt-5 rounded-xl border-l-4 border-bps-green-success bg-soft-green/50 p-4">
            <p class="text-xs font-semibold leading-relaxed text-dark-navy">
              Prinsip utama: data baru boleh disebut terverifikasi setelah petugas membandingkan titik Google Maps,
              identitas usaha, dan informasi alamat pada halaman detail usaha.
            </p>
          </div>
        </section>

        <section id="instalasi-extension" aria-labelledby="instalasi-extension-title" class="scroll-mt-24 border-t border-border-default p-5 sm:p-7">
          <SectionHeading
            heading-id="instalasi-extension-title"
            number="02"
            icon="extension"
            title="Instalasi Chrome Extension"
            description="Pasang extension sekali pada browser Chrome yang dipakai untuk scraping."
          />

          <ol class="mt-6 space-y-4">
            <li v-for="(step, index) in installationSteps" :key="step.title" class="grid gap-3 sm:grid-cols-[36px_minmax(0,1fr)]">
              <span class="flex h-9 w-9 items-center justify-center rounded-full bg-bps-blue-primary text-xs font-bold text-white" aria-hidden="true">{{ index + 1 }}</span>
              <div class="border-b border-border-default pb-4 last:border-b-0">
                <h3 class="text-sm font-bold text-dark-navy">{{ step.title }}</h3>
                <p class="mt-1 max-w-3xl text-xs leading-relaxed text-slate-secondary" v-html="step.description"></p>
              </div>
            </li>
          </ol>

          <div class="mt-5 grid gap-3 md:grid-cols-2">
            <div class="rounded-xl border border-pastel-orange bg-soft-orange/45 p-4">
              <h3 class="flex items-center gap-2 text-xs font-bold text-secondary">
                <span class="material-symbols-outlined text-lg" aria-hidden="true">warning</span>
                Jangan pilih file ZIP saat Load Unpacked
              </h3>
              <p class="mt-2 text-xs leading-relaxed text-slate-body">Ekstrak ZIP terlebih dahulu, lalu pilih folder yang berisi <code>manifest.json</code>.</p>
            </div>
            <div class="rounded-xl border border-pastel-blue bg-ice-blue p-4">
              <h3 class="flex items-center gap-2 text-xs font-bold text-bps-blue-primary">
                <span class="material-symbols-outlined text-lg" aria-hidden="true">link</span>
                URL API produksi
              </h3>
              <p class="mt-2 break-all font-mono text-xs text-dark-navy">https://bps-verif-location.pinnhost.my.id</p>
            </div>
          </div>

          <div class="mt-6 overflow-hidden rounded-2xl border border-pastel-blue bg-ice-blue/50">
            <div class="border-b border-pastel-blue bg-bps-blue-primary px-4 py-4 text-white sm:px-5">
              <div class="flex items-start gap-3">
                <span class="material-symbols-outlined mt-0.5 text-xl" aria-hidden="true">phonelink_lock</span>
                <div>
                  <h3 class="text-sm font-extrabold">Hubungkan Extension dengan Kode Pairing</h3>
                  <p class="mt-1 text-xs leading-relaxed text-blue-50">
                    Pairing dilakukan satu kali untuk menghubungkan extension dengan akun aplikasi secara aman.
                    Email dan password login tidak dimasukkan ke extension.
                  </p>
                </div>
              </div>
            </div>

            <ol class="grid gap-3 p-4 sm:p-5 lg:grid-cols-2">
              <li v-for="(step, index) in pairingSteps" :key="step.title" class="flex gap-3 rounded-xl border border-border-default bg-surface-white p-4">
                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-dark-navy font-mono text-[11px] font-bold text-white" aria-hidden="true">{{ index + 1 }}</span>
                <div>
                  <h4 class="text-xs font-bold text-dark-navy">{{ step.title }}</h4>
                  <p class="mt-1 text-xs leading-relaxed text-slate-secondary" v-html="step.description"></p>
                </div>
              </li>
            </ol>

            <div class="grid gap-3 border-t border-pastel-blue p-4 sm:p-5 lg:grid-cols-[minmax(0,1fr)_minmax(280px,0.72fr)]">
              <div class="rounded-xl border border-pastel-orange bg-soft-orange/60 p-4">
                <h4 class="flex items-center gap-2 text-xs font-bold text-secondary">
                  <span class="material-symbols-outlined text-lg" aria-hidden="true">timer</span>
                  Ketentuan kode pairing
                </h4>
                <ul class="mt-2 space-y-1.5 text-xs leading-relaxed text-slate-body">
                  <li>Kode hanya berlaku 5 menit dan hanya dapat dipakai satu kali.</li>
                  <li>Jika kedaluwarsa atau sudah digunakan, tutup modal lalu buat kode baru.</li>
                  <li>Tombol <strong>Simpan</strong> pada widget hanya menyimpan URL server; tombol tersebut tidak melakukan pairing.</li>
                </ul>
              </div>

              <div class="rounded-xl border border-pastel-green bg-soft-green/55 p-4">
                <h4 class="flex items-center gap-2 text-xs font-bold text-bps-green-dark">
                  <span class="material-symbols-outlined text-lg" aria-hidden="true">check_circle</span>
                  Tanda koneksi berhasil
                </h4>
                <p class="mt-2 text-xs leading-relaxed text-slate-body">
                  Popup menampilkan <strong>Terhubung sebagai</strong>. Setelah kembali ke Google Maps dan menekan
                  <strong>Sync</strong>, widget menampilkan status <strong>READY</strong> bila antrean tersedia.
                </p>
              </div>
            </div>
          </div>
        </section>

        <section id="menjalankan-scraping" aria-labelledby="menjalankan-scraping-title" class="scroll-mt-24 border-t border-border-default p-5 sm:p-7">
          <SectionHeading
            heading-id="menjalankan-scraping-title"
            number="03"
            icon="travel_explore"
            title="Tutorial Menjalankan Scraping"
            description="Ikuti urutan ini agar antrean dan extension menggunakan data server terbaru."
          />

          <ol class="mt-6 space-y-5">
            <li v-for="(step, index) in scrapingSteps" :key="step.title" class="grid gap-3 sm:grid-cols-[44px_minmax(0,1fr)]">
              <span class="flex h-11 w-11 items-center justify-center rounded-xl border border-pastel-blue bg-ice-blue font-mono text-xs font-bold text-bps-blue-primary" aria-hidden="true">{{ index + 1 }}</span>
              <div>
                <h3 class="text-sm font-bold text-dark-navy">{{ step.title }}</h3>
                <p class="mt-1 max-w-3xl text-xs leading-relaxed text-slate-secondary">{{ step.description }}</p>
              </div>
            </li>
          </ol>

          <div class="mt-6 overflow-x-auto rounded-xl border border-border-default">
            <table class="w-full min-w-[620px] text-left text-xs">
              <caption class="sr-only">Fungsi kontrol pada widget extension</caption>
              <thead class="bg-ice-blue text-[11px] uppercase tracking-wide text-slate-secondary">
                <tr>
                  <th scope="col" class="px-4 py-3">Kontrol</th>
                  <th scope="col" class="px-4 py-3">Fungsi</th>
                  <th scope="col" class="px-4 py-3">Kapan Digunakan</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-border-default text-slate-body">
                <tr v-for="control in scraperControls" :key="control.name">
                  <th scope="row" class="px-4 py-3 font-bold text-dark-navy">{{ control.name }}</th>
                  <td class="px-4 py-3 leading-relaxed">{{ control.function }}</td>
                  <td class="px-4 py-3 leading-relaxed">{{ control.when }}</td>
                </tr>
              </tbody>
            </table>
          </div>
        </section>

        <section id="cara-kerja" aria-labelledby="cara-kerja-title" class="scroll-mt-24 border-t border-border-default p-5 sm:p-7">
          <SectionHeading
            heading-id="cara-kerja-title"
            number="04"
            icon="policy"
            title="Cara Kerja dan Integritas Data"
            description="Memahami apa yang dilakukan sistem membantu petugas menilai hasil secara objektif."
          />

          <div class="mt-6 divide-y divide-border-default rounded-xl border border-border-default">
            <div v-for="item in integrityItems" :key="item.title" class="grid gap-2 p-4 sm:grid-cols-[190px_minmax(0,1fr)] sm:gap-5">
              <h3 class="text-xs font-bold text-dark-navy">{{ item.title }}</h3>
              <p class="text-xs leading-relaxed text-slate-secondary">{{ item.description }}</p>
            </div>
          </div>

          <div class="mt-5 rounded-xl border border-red-200 bg-red-50 p-4">
            <h3 class="flex items-center gap-2 text-xs font-bold text-red-800">
              <span class="material-symbols-outlined text-lg" aria-hidden="true">location_off</span>
              Koordinat tidak boleh direkayasa
            </h3>
            <p class="mt-2 text-xs leading-relaxed text-red-700">
              Jika extension tidak mendapatkan pasangan latitude dan longitude yang valid, hasil wajib dianggap
              <strong>NOT_FOUND</strong>. Jangan mengisi titik pusat wilayah, koordinat default, atau titik usaha lain sebagai pengganti.
            </p>
          </div>
        </section>

        <section id="verifikasi-lapangan" aria-labelledby="verifikasi-lapangan-title" class="scroll-mt-24 border-t border-border-default p-5 sm:p-7">
          <SectionHeading
            heading-id="verifikasi-lapangan-title"
            number="05"
            icon="fact_check"
            title="Tutorial Verifikasi Lapangan"
            description="Pengesahan dilakukan dari halaman detail setiap usaha setelah hasil Google Maps diperiksa."
          />

          <ol class="mt-6 space-y-4">
            <li v-for="(step, index) in verificationSteps" :key="step.title" class="rounded-xl border border-border-default bg-main-background p-4">
              <div class="flex items-start gap-3">
                <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-dark-navy font-mono text-[11px] font-bold text-white" aria-hidden="true">{{ index + 1 }}</span>
                <div>
                  <h3 class="text-sm font-bold text-dark-navy">{{ step.title }}</h3>
                  <p class="mt-1 text-xs leading-relaxed text-slate-secondary">{{ step.description }}</p>
                </div>
              </div>
            </li>
          </ol>

          <div class="mt-5 rounded-xl border-l-4 border-secondary bg-soft-orange/45 p-4">
            <h3 class="text-xs font-bold text-secondary">Catatan petugas bukan pengganti pemeriksaan</h3>
            <p class="mt-1 text-xs leading-relaxed text-slate-body">
              Gunakan catatan untuk menjelaskan perbedaan kecil, nama lokal, perubahan papan nama, patokan lokasi,
              atau informasi tambahan yang diketahui petugas. Catatan harus faktual, singkat, dan dapat ditelusuri.
            </p>
          </div>

          <div class="mt-5 flex flex-wrap gap-2.5">
            <router-link
              to="/businesses"
              class="inline-flex min-h-11 items-center gap-2 rounded-xl bg-bps-green-success px-4 py-2.5 text-xs font-bold text-white transition-colors hover:bg-bps-green-dark focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-bps-green-success active:translate-y-px"
            >
              <span class="material-symbols-outlined text-lg" aria-hidden="true">business</span>
              Buka Data Usaha
            </router-link>
          </div>
        </section>

        <section id="keputusan-status" aria-labelledby="keputusan-status-title" class="scroll-mt-24 border-t border-border-default p-5 sm:p-7">
          <SectionHeading
            heading-id="keputusan-status-title"
            number="06"
            icon="rule_settings"
            title="Panduan Keputusan Status"
            description="Pilih status berdasarkan bukti yang tersedia, bukan berdasarkan confidence score saja."
          />

          <div class="mt-6 grid gap-4 md:grid-cols-2 xl:grid-cols-5">
            <article v-for="status in statusGuides" :key="status.name" class="rounded-xl border p-4" :class="status.cardClass">
              <div class="flex items-center gap-2">
                <span class="material-symbols-outlined text-xl" :class="status.iconClass" aria-hidden="true">{{ status.icon }}</span>
                <h3 class="text-sm font-extrabold" :class="status.titleClass">{{ status.name }}</h3>
              </div>
              <p class="mt-3 text-xs leading-relaxed text-slate-body">{{ status.description }}</p>
              <p class="mt-3 text-[11px] font-bold uppercase tracking-wide text-slate-secondary">Gunakan ketika</p>
              <ul class="mt-2 space-y-2 text-xs text-slate-body">
                <li v-for="condition in status.conditions" :key="condition" class="flex items-start gap-2">
                  <span class="material-symbols-outlined mt-0.5 text-sm" :class="status.iconClass" aria-hidden="true">check</span>
                  <span class="leading-relaxed">{{ condition }}</span>
                </li>
              </ul>
            </article>
          </div>
        </section>

        <section id="troubleshooting" aria-labelledby="troubleshooting-title" class="scroll-mt-24 border-t border-border-default p-5 sm:p-7">
          <SectionHeading
            heading-id="troubleshooting-title"
            number="07"
            icon="build_circle"
            title="Troubleshooting"
            description="Periksa penyebab umum berikut sebelum mengubah data atau mengulang seluruh proses."
          />

          <div class="mt-6 divide-y divide-border-default rounded-xl border border-border-default">
            <details v-for="item in troubleshootingItems" :key="item.problem" class="group p-4">
              <summary class="flex cursor-pointer list-none items-center justify-between gap-4 text-sm font-bold text-dark-navy focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-bps-blue-primary">
                <span>{{ item.problem }}</span>
                <span class="material-symbols-outlined text-lg text-bps-blue-primary transition-transform group-open:rotate-180" aria-hidden="true">expand_more</span>
              </summary>
              <div class="mt-3 max-w-3xl border-l-2 border-pastel-blue pl-4">
                <p class="text-xs leading-relaxed text-slate-secondary">{{ item.solution }}</p>
              </div>
            </details>
          </div>

          <div class="mt-6 rounded-xl bg-dark-navy p-5 text-white">
            <h3 class="text-sm font-bold">Checklist sebelum menyelesaikan pekerjaan</h3>
            <ul class="mt-3 grid gap-2 text-xs text-slate-200 md:grid-cols-2">
              <li v-for="item in finalChecklist" :key="item" class="flex items-start gap-2">
                <span class="material-symbols-outlined mt-0.5 text-base text-pastel-green" aria-hidden="true">check_circle</span>
                <span class="leading-relaxed">{{ item }}</span>
              </li>
            </ul>
          </div>
        </section>
      </article>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref } from 'vue';
import SectionHeading from '../components/documentation/SectionHeading.vue';
import http from '../api/http';
import { useToast } from '../composables/useToast';
import { downloadAuthenticatedExtension } from '../utils/authenticatedDownload';

const toast = useToast();
const downloadingExtension = ref(false);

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

const tableOfContents = [
  { id: 'alur-sistem', label: 'Gambaran Alur Sistem' },
  { id: 'instalasi-extension', label: 'Instalasi Extension' },
  { id: 'menjalankan-scraping', label: 'Menjalankan Scraping' },
  { id: 'cara-kerja', label: 'Cara Kerja Data' },
  { id: 'verifikasi-lapangan', label: 'Verifikasi Lapangan' },
  { id: 'keputusan-status', label: 'Keputusan Status' },
  { id: 'troubleshooting', label: 'Troubleshooting' },
];

const pipelineSteps = [
  { title: 'Import', description: 'Data usaha masuk dari CSV atau Excel dan dibuat sebagai data master.' },
  { title: 'Antrean', description: 'Usaha tanpa koordinat valid masuk ke antrean pencarian.' },
  { title: 'Scraping', description: 'Extension mencari titik usaha dan mengirim bukti kandidat.' },
  { title: 'Draft', description: 'Hasil tersimpan sebagai kandidat dan belum dianggap terverifikasi.' },
  { title: 'Verifikasi', description: 'Petugas menetapkan Valid, Tidak Valid, atau tetap Draft.' },
];

const installationSteps = [
  { title: 'Unduh paket extension', description: 'Klik tombol <strong>Unduh Extension</strong> pada halaman ini atau halaman Scraper Bridge.' },
  { title: 'Ekstrak file ZIP', description: 'Ekstrak <code>palu-maps-extension.zip</code> ke folder tetap yang tidak akan dipindahkan selama extension digunakan.' },
  { title: 'Buka pengelola extension Chrome', description: 'Masukkan <code>chrome://extensions</code> pada address bar, lalu aktifkan <strong>Developer mode</strong>.' },
  { title: 'Muat folder extension', description: 'Klik <strong>Load unpacked</strong>, lalu pilih folder hasil ekstrak yang berisi file <code>manifest.json</code>.' },
  { title: 'Lanjutkan ke proses pairing', description: 'Setelah extension terpasang, ikuti panduan <strong>Hubungkan Extension dengan Kode Pairing</strong> di bawah ini sebelum memulai scraping.' },
];

const pairingSteps = [
  { title: 'Buat kode dari Scraper Bridge', description: 'Login ke aplikasi, buka menu <strong>Scraper Bridge</strong>, lalu klik <strong>Hubungkan Extension</strong>. Biarkan modal kode tetap terbuka.' },
  { title: 'Buka popup extension', description: 'Klik <strong>ikon puzzle</strong> pada toolbar Chrome, lalu pilih <strong>Palu Maps Scraper</strong>.' },
  { title: 'Isi URL dan nama perangkat', description: 'Gunakan URL <code>https://bps-verif-location.pinnhost.my.id</code>. Nama perangkat boleh diisi bebas agar komputer mudah dikenali.' },
  { title: 'Masukkan kode', description: 'Salin kode dari aplikasi ke kolom <strong>Kode Pairing</strong> pada popup extension.' },
  { title: 'Hubungkan extension', description: 'Klik <strong>Hubungkan Extension</strong> pada popup dan tunggu sampai muncul tulisan <strong>Terhubung sebagai</strong>.' },
  { title: 'Sinkronkan di Google Maps', description: 'Buka atau muat ulang Google Maps, lalu klik <strong>Sync</strong> pada widget. Jika antrean tersedia, status berubah menjadi <strong>READY</strong> dan scraping dapat dimulai.' },
];

const scrapingSteps = [
  { title: 'Buka Scraper Bridge', description: 'Periksa jumlah antrean. Gunakan Perbarui Antrean untuk memastikan daftar terbaru sudah terbaca dari server.' },
  { title: 'Buka Google Maps', description: 'Buka maps.google.com pada tab Chrome. Widget BPS Palu Scraper akan muncul di halaman Google Maps.' },
  { title: 'Sinkronkan antrean', description: 'Klik Sync pada widget. Pastikan target usaha dan jumlah antrean tampil sebelum proses dimulai.' },
  { title: 'Pilih delay yang wajar', description: 'Gunakan delay 3 detik sebagai titik awal agar halaman Google Maps memiliki waktu memuat hasil secara stabil.' },
  { title: 'Mulai scraping', description: 'Klik Mulai Scraping. Extension mengetik query usaha, membaca hasil tempat, mengambil koordinat presisi, lalu mengirim kandidat ke API.' },
  { title: 'Pantau log proses', description: 'Perhatikan jumlah sukses, gagal, target saat ini, dan pesan log. Jangan menutup tab Google Maps selama proses berjalan.' },
  { title: 'Tindak lanjuti hasil', description: 'Setelah antrean selesai, buka Data Usaha untuk memeriksa hasil dan melakukan verifikasi satu per satu.' },
];

const scraperControls = [
  { name: 'Sync', function: 'Mengambil ulang antrean terbaru dari server.', when: 'Sebelum mulai atau setelah data baru di-import.' },
  { name: 'Mulai Scraping', function: 'Menjalankan pencarian otomatis dari item antrean pertama.', when: 'Setelah API, target, dan jumlah antrean sudah benar.' },
  { name: 'Jeda / Lanjut', function: 'Menghentikan sementara tanpa membuang posisi antrean.', when: 'Saat perlu memeriksa hasil atau menggunakan Google Maps secara manual.' },
  { name: 'Stop', function: 'Mengakhiri sesi scraping aktif.', when: 'Saat ingin menghentikan pekerjaan dan memulai sesi baru nanti.' },
  { name: 'Delay', function: 'Mengatur jeda antarproses pencarian.', when: 'Naikkan delay bila Google Maps lambat atau hasil belum selesai dimuat.' },
];

const integrityItems = [
  { title: 'Query pencarian', description: 'Sistem menggunakan nama usaha dan konteks wilayah yang tersedia. Nama legal dapat dibersihkan agar lebih sesuai dengan cara tempat ditulis di Google Maps.' },
  { title: 'Koordinat presisi', description: 'Extension mengambil koordinat pin Google Place, bukan koordinat viewport atau titik tengah peta.' },
  { title: 'Provenance sumber', description: 'Setiap kandidat menyimpan platform, query, URL sumber, waktu pencarian, dan metode pengambilan agar dapat ditelusuri.' },
  { title: 'Confidence score', description: 'Nilai confidence membantu prioritas pemeriksaan berdasarkan kemiripan nama, wilayah, dan sinyal pendukung. Nilai ini bukan keputusan verifikasi.' },
  { title: 'Status lokasi', description: 'FOUND hanya boleh digunakan bila tersedia pasangan koordinat valid. Tanpa koordinat, statusnya NOT_FOUND.' },
  { title: 'Status verifikasi', description: 'Hasil scraping tetap DRAFT. Petugas dapat menetapkan VALID, INVALID, CLOSED_PERMANENTLY, atau AMBIGUOUS melalui Panel Verifikasi Lapangan.' },
  { title: 'Gangguan jaringan', description: 'Kegagalan jaringan membuat extension menunggu. Setelah API dapat dijangkau kembali, extension memeriksa status item dan melanjutkan secara otomatis.' },
];

const verificationSteps = [
  { title: 'Buka daftar Data Usaha', description: 'Cari nama atau ID usaha, lalu klik ikon Detail pada baris yang akan diperiksa.' },
  { title: 'Periksa profil dan riwayat hasil', description: 'Bandingkan nama usaha, kode wilayah, confidence, sumber kandidat, alamat, serta koordinat yang ditemukan.' },
  { title: 'Buka titik lokasi di Google Maps', description: 'Klik Buka Titik Lokasi di Google Maps. Pastikan halaman yang terbuka adalah profil tempat usaha yang dimaksud, bukan hanya pin koordinat tanpa identitas.' },
  { title: 'Cocokkan bukti', description: 'Periksa nama tempat, kategori, alamat, foto atau Street View bila tersedia, dan kesesuaian wilayah SLS. Jangan mengandalkan satu indikator saja.' },
  { title: 'Lengkapi alamat terverifikasi', description: 'Kembali ke aplikasi. Periksa alamat lengkap, nama jalan, dan lorong atau gang. Koreksi hanya jika memiliki bukti yang memadai.' },
  { title: 'Pilih status', description: 'Pilih Valid bila bukti cocok, Tidak Valid bila jelas salah, Toko Tutup Permanen bila usaha terkonfirmasi sudah berhenti, Ambigu bila bukti bertentangan, atau Draft bila pemeriksaan belum selesai.' },
  { title: 'Tambahkan catatan', description: 'Jika terdapat perbedaan kecil atau informasi tambahan yang diketahui petugas, jelaskan secara faktual pada kolom Catatan Verifikasi.' },
  { title: 'Simpan status verifikasi', description: 'Klik Simpan Status Verifikasi. Muat ulang detail untuk memastikan status, alamat, dan catatan telah tersimpan.' },
];

const statusGuides = [
  {
    name: 'DRAFT',
    icon: 'edit_note',
    cardClass: 'border-border-default bg-ice-blue/45',
    iconClass: 'text-slate-secondary',
    titleClass: 'text-dark-navy',
    description: 'Belum ada keputusan final. Status aman untuk hasil scraping baru atau bukti yang masih meragukan.',
    conditions: ['Profil Google Maps belum dapat dipastikan.', 'Ada beberapa kandidat yang sama kuat.', 'Petugas membutuhkan informasi atau pengecekan tambahan.'],
  },
  {
    name: 'VALID',
    icon: 'verified',
    cardClass: 'border-pastel-green bg-soft-green/40',
    iconClass: 'text-bps-green-success',
    titleClass: 'text-bps-green-dark',
    description: 'Titik dan identitas usaha sesuai dengan data yang diperiksa petugas.',
    conditions: ['Nama atau identitas usaha dapat dikenali.', 'Titik berada pada lokasi usaha yang benar.', 'Alamat dan wilayah konsisten atau perbedaannya dapat dijelaskan.'],
  },
  {
    name: 'INVALID',
    icon: 'cancel',
    cardClass: 'border-red-200 bg-red-50',
    iconClass: 'text-red-600',
    titleClass: 'text-red-800',
    description: 'Kandidat terbukti bukan usaha yang dimaksud atau titiknya salah.',
    conditions: ['Profil Google Maps milik usaha lain.', 'Lokasi berada di luar wilayah yang relevan tanpa bukti pendukung.', 'Nama serupa tetapi identitas, kategori, atau alamat jelas berbeda.'],
  },
  {
    name: 'CLOSED_PERMANENTLY',
    icon: 'domain_disabled',
    cardClass: 'border-orange-200 bg-orange-50',
    iconClass: 'text-orange-600',
    titleClass: 'text-orange-800',
    description: 'Lokasi dan identitas usaha dikenali, tetapi usaha terkonfirmasi sudah tutup permanen.',
    conditions: ['Google Maps menandai tutup permanen dan bukti lain konsisten.', 'Petugas menemukan lokasi tetapi kegiatan usaha sudah berhenti.', 'Catatan lapangan wajib menjelaskan bukti penutupan.'],
  },
  {
    name: 'AMBIGUOUS',
    icon: 'help',
    cardClass: 'border-violet-200 bg-violet-50',
    iconClass: 'text-violet-600',
    titleClass: 'text-violet-800',
    description: 'Bukti yang tersedia saling bertentangan atau beberapa kandidat sama kuat sehingga belum dapat diputuskan.',
    conditions: ['Ada lebih dari satu kandidat yang masuk akal.', 'Nama cocok tetapi alamat, kategori, atau wilayah bertentangan.', 'Catatan lapangan wajib menjelaskan sumber ambiguitas.'],
  },
];

const troubleshootingItems = [
  { problem: 'Widget extension tidak muncul di Google Maps', solution: 'Buka chrome://extensions, pastikan extension aktif dan tidak menampilkan error. Muat ulang tab Google Maps setelah extension diaktifkan.' },
  { problem: 'Antrean kosong padahal masih ada data', solution: 'Klik Perbarui Antrean pada Scraper Bridge, lalu klik Sync pada widget. Pastikan usaha memang berstatus PENDING atau NOT_FOUND dan belum memiliki koordinat valid.' },
  { problem: 'Muncul pesan Failed to fetch atau API tidak terjangkau', solution: 'Jangan mengulang item secara manual. Extension akan masuk mode menunggu dan mencoba kembali. Periksa internet serta URL API; proses akan dilanjutkan otomatis saat koneksi pulih.' },
  { problem: 'Google Maps memuat terlalu lambat', solution: 'Jeda proses, naikkan nilai Delay, lalu pilih Lanjut. Hindari membuka terlalu banyak tab atau menggunakan koneksi yang tidak stabil.' },
  { problem: 'Hasil ditemukan tetapi koordinat tidak tersedia', solution: 'Biarkan hasil berstatus NOT_FOUND atau DRAFT. Jangan memakai koordinat pusat peta, koordinat SLS, atau titik usaha lain.' },
  { problem: 'Nama orang tidak menghasilkan tempat usaha yang meyakinkan', solution: 'Jangan memaksakan kandidat. Simpan sebagai DRAFT atau NOT_FOUND dan tambahkan catatan untuk pencarian lanjutan melalui sumber resmi lain ketika integrasi tersedia.' },
  { problem: 'Terdapat dua usaha dengan nama dan lokasi mirip', solution: 'Periksa Riwayat Hasil Pencarian dan menu Duplikat Usaha. Jangan menghapus atau menggabungkan data sebelum identitas keduanya dipastikan.' },
  { problem: 'Tombol Google Maps hanya membuka koordinat', solution: 'Periksa provenance kandidat. Jika URL Google Place tersedia, aplikasi akan memprioritaskannya; jika tidak, aplikasi memakai pencarian nama dan koordinat sebagai fallback.' },
];

const finalChecklist = [
  'Antrean sudah disinkronkan sebelum scraping dimulai.',
  'Tidak ada koordinat default atau koordinat buatan.',
  'Sumber dan URL kandidat dapat ditelusuri.',
  'Setiap hasil scraping baru tetap berstatus DRAFT.',
  'Google Maps dibuka dan diperiksa sebelum memilih VALID.',
  'Perbedaan atau informasi tambahan dicatat secara faktual.',
  'Alamat terverifikasi hanya disimpan untuk status VALID.',
  'Hasil yang bukti-buktinya bertentangan diberi status AMBIGUOUS dan catatan yang jelas.',
];
</script>
