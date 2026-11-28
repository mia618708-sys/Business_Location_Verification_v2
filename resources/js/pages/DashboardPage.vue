<template>
  <div class="space-y-6">
    <!-- Bento Grid Metric Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
      <!-- Card 1: Total Usaha -->
      <div class="bg-surface-white border border-border-default rounded-2xl p-5 elevation-sm flex flex-col justify-between hover:shadow-md transition-shadow">
        <div class="flex justify-between items-start mb-4">
          <div class="w-10 h-10 rounded-xl bg-surface-variant flex items-center justify-center text-bps-blue-primary">
            <span class="material-symbols-outlined text-2xl">storefront</span>
          </div>
          <span class="px-2.5 py-1 bg-surface-variant text-bps-blue-primary rounded-lg font-sans text-label-meta uppercase tracking-wider font-bold">
            Total
          </span>
        </div>
        <div>
          <h3 class="font-sans text-body-regular text-slate-secondary mb-1">Total Data Usaha</h3>
          <div class="flex items-baseline gap-2">
            <span class="font-headline text-headline-lg font-extrabold text-bps-blue-primary">
              {{ summary.total_businesses.toLocaleString() }}
            </span>
            <span class="font-sans text-xs text-slate-secondary">entitas</span>
          </div>
        </div>
      </div>

      <!-- Card 2: Lokasi Ditemukan -->
      <div class="bg-surface-white border border-border-default rounded-2xl p-5 elevation-sm flex flex-col justify-between hover:shadow-md transition-shadow">
        <div class="flex justify-between items-start mb-4">
          <div class="w-10 h-10 rounded-xl bg-soft-green flex items-center justify-center text-bps-green-success">
            <span class="material-symbols-outlined text-2xl">location_on</span>
          </div>
          <span class="px-2.5 py-1 bg-soft-green text-bps-green-success rounded-lg font-sans text-label-meta uppercase tracking-wider font-bold">
            Spatial
          </span>
        </div>
        <div>
          <h3 class="font-sans text-body-regular text-slate-secondary mb-1">Lokasi Terpetakan</h3>
          <div class="flex items-baseline gap-2">
            <span class="font-headline text-headline-lg font-extrabold text-bps-green-success">
              {{ summary.located_count.toLocaleString() }}
            </span>
            <span class="font-sans text-body-semibold text-slate-secondary">/ {{ locatedPercentage }}%</span>
          </div>
        </div>
      </div>

      <!-- Card 3: Potensi Duplikat -->
      <div class="bg-surface-white border border-border-default rounded-2xl p-5 elevation-sm flex flex-col justify-between hover:shadow-md transition-shadow">
        <div class="flex justify-between items-start mb-4">
          <div class="w-10 h-10 rounded-xl bg-soft-orange flex items-center justify-center text-bps-orange-secondary">
            <span class="material-symbols-outlined text-2xl">content_copy</span>
          </div>
          <span class="px-2.5 py-1 bg-soft-orange text-bps-orange-secondary rounded-lg font-sans text-label-meta uppercase tracking-wider font-bold">
            Review
          </span>
        </div>
        <div>
          <h3 class="font-sans text-body-regular text-slate-secondary mb-1">Potensi Duplikasi</h3>
          <div class="flex items-baseline gap-2">
            <span class="font-headline text-headline-lg font-extrabold text-bps-orange-secondary">
              {{ summary.duplicate_pairs_count }}
            </span>
            <span class="font-sans text-body-semibold text-slate-secondary">Pasang</span>
          </div>
        </div>
      </div>

      <!-- Card 4: Terverifikasi Lapangan -->
      <div class="bg-surface-white border border-border-default rounded-2xl p-5 elevation-sm flex flex-col justify-between hover:shadow-md transition-shadow">
        <div class="flex justify-between items-start mb-4">
          <div class="w-10 h-10 rounded-xl bg-pastel-blue flex items-center justify-center text-primary-container">
            <span class="material-symbols-outlined text-2xl">verified</span>
          </div>
          <span class="px-2.5 py-1 bg-pastel-blue text-primary-container rounded-lg font-sans text-label-meta uppercase tracking-wider font-bold">
            Field
          </span>
        </div>
        <div>
          <h3 class="font-sans text-body-regular text-slate-secondary mb-1">Terverifikasi Lapangan</h3>
          <div class="flex items-baseline gap-2">
            <span class="font-headline text-headline-lg font-extrabold text-primary-container">
              {{ summary.verified_count }}
            </span>
            <span class="font-sans text-body-semibold text-slate-secondary">Usaha</span>
          </div>
        </div>
      </div>
    </div>

    <!-- Main Activity Area (2 Columns) -->
    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
      <!-- Left Span 2: Progress Pipeline & Recent Table -->
      <div class="xl:col-span-2 space-y-6">
        <!-- Progress Pipeline -->
        <div class="bg-surface-white border border-border-default rounded-2xl p-6 elevation-sm">
          <h3 class="font-headline text-headline-sm font-bold text-dark-navy mb-6 flex items-center gap-2">
            <span class="material-symbols-outlined text-slate-secondary">timeline</span>
            Progress Pipeline Pemulihan Wilayah
          </h3>

          <div class="relative pt-3 pb-2">
            <!-- Background line -->
            <div class="absolute top-1/2 left-0 w-full h-1 bg-surface-variant -translate-y-1/2 rounded-full z-0"></div>
            <!-- Active line -->
            <div
              class="absolute top-1/2 left-0 h-1 bg-bps-blue-primary -translate-y-1/2 rounded-full z-0 transition-all duration-500"
              :style="{ width: summary.pipeline.overall_percent + '%' }"
            ></div>

            <div class="relative z-10 flex justify-between items-center w-full">
              <!-- Stage 1: Ingestion -->
              <div class="flex flex-col items-center">
                <div class="w-9 h-9 rounded-full flex items-center justify-center mb-2 shadow-xs border-2" :class="pipelineStageClass(summary.pipeline.ingestion_percent)">
                  <span class="material-symbols-outlined text-base">cloud_download</span>
                </div>
                <span class="font-sans text-label-meta text-dark-navy font-bold">Ingestion</span>
                <span class="font-mono text-mono-data text-slate-secondary mt-0.5">{{ summary.pipeline.ingestion_percent }}%</span>
              </div>

              <!-- Stage 2: Duplicate Resolution (De-Duplication before Scraping) -->
              <div class="flex flex-col items-center">
                <div class="w-9 h-9 rounded-full flex items-center justify-center mb-2 shadow-xs border-2" :class="pipelineStageClass(summary.pipeline.deduplication_percent)">
                  <span class="material-symbols-outlined text-base">filter_alt</span>
                </div>
                <span class="font-sans text-label-meta text-dark-navy font-bold">De-Duplication</span>
                <span class="font-mono text-mono-data text-slate-secondary mt-0.5">{{ summary.pipeline.deduplication_percent }}%</span>
              </div>

              <!-- Stage 3: Spatial Scraping (Targeted on Unique Businesses) -->
              <div class="flex flex-col items-center">
                <div class="w-9 h-9 rounded-full flex items-center justify-center mb-2 shadow-xs border-2" :class="pipelineStageClass(summary.pipeline.scraping_percent)">
                  <span class="material-symbols-outlined text-base">my_location</span>
                </div>
                <span class="font-sans text-label-meta text-dark-navy font-bold">Scraping</span>
                <span class="font-mono text-mono-data text-slate-secondary mt-0.5">{{ summary.pipeline.scraping_percent }}%</span>
              </div>

              <!-- Stage 4: Field Verification -->
              <div class="flex flex-col items-center">
                <div class="w-9 h-9 rounded-full flex items-center justify-center mb-2 shadow-xs border-2" :class="pipelineStageClass(summary.pipeline.verification_percent)">
                  <span class="material-symbols-outlined text-base">fact_check</span>
                </div>
                <span class="font-sans text-label-meta text-slate-secondary font-bold">Verification</span>
                <span class="font-mono text-mono-data text-slate-secondary mt-0.5">{{ summary.pipeline.verification_percent }}%</span>
              </div>
            </div>
          </div>
        </div>

        <!-- Recent Activity Table -->
        <div class="bg-surface-white border border-border-default rounded-2xl overflow-hidden elevation-sm">
          <div class="px-6 py-4 border-b border-border-default flex justify-between items-center bg-surface-white">
            <h3 class="font-headline text-headline-sm font-bold text-dark-navy flex items-center gap-2">
              <span class="material-symbols-outlined text-slate-secondary">history</span>
              Data Usaha Terbaru
            </h3>
            <router-link to="/businesses" class="text-bps-blue-primary font-sans text-body-semibold hover:underline flex items-center gap-1">
              <span>Lihat Semua</span>
              <span class="material-symbols-outlined text-sm">chevron_right</span>
            </router-link>
          </div>

          <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
              <thead>
                <tr class="bg-ice-blue border-b border-border-default">
                  <th class="px-5 py-3 font-sans text-label-meta text-slate-secondary uppercase tracking-wider">ID Usaha</th>
                  <th class="px-5 py-3 font-sans text-label-meta text-slate-secondary uppercase tracking-wider">Nama Usaha</th>
                  <th class="px-5 py-3 font-sans text-label-meta text-slate-secondary uppercase tracking-wider">Koordinat</th>
                  <th class="px-5 py-3 font-sans text-label-meta text-slate-secondary uppercase tracking-wider">Akurasi</th>
                  <th class="px-5 py-3 font-sans text-label-meta text-slate-secondary uppercase tracking-wider text-right">Aksi</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-border-default">
                <tr
                  v-for="item in recentBusinesses"
                  :key="item.id"
                  class="hover:bg-ice-blue/60 transition-colors"
                >
                  <td class="px-5 py-3 font-mono text-mono-data text-slate-secondary">#{{ item.id }}</td>
                  <td class="px-5 py-3">
                    <p class="font-sans text-body-semibold text-dark-navy">{{ item.original_name }}</p>
                    <p class="text-xs text-slate-secondary truncate max-w-xs">{{ item.address || item.normalized_address || 'Belum ada alamat' }}</p>
                  </td>
                  <td class="px-5 py-3">
                    <span v-if="hasMappedCoordinate(item)" class="font-mono text-xs text-bps-blue-primary bg-soft-blue px-2 py-0.5 rounded-lg">
                      {{ item.latitude?.toFixed(4) }}, {{ item.longitude?.toFixed(4) }}
                    </span>
                    <span v-else class="text-xs text-slate-secondary italic">Koordinat tidak ditemukan</span>
                  </td>
                  <td class="px-5 py-3">
                    <div class="flex items-center gap-2">
                      <div v-if="confidencePercent(item.location_confidence) !== null" class="w-16 bg-surface-variant rounded-full h-2 overflow-hidden">
                        <div
                          class="h-full rounded-full"
                          :class="Number(confidencePercent(item.location_confidence)) >= 70 ? 'bg-bps-green-success' : 'bg-bps-orange-secondary'"
                          :style="{ width: confidencePercent(item.location_confidence) + '%' }"
                        ></div>
                      </div>
                      <span class="font-mono text-xs font-semibold text-slate-body">
                        {{ confidenceText(item.location_confidence) }}
                      </span>
                    </div>
                  </td>
                  <td class="px-5 py-3 text-right">
                    <router-link
                      :to="`/businesses/${item.id}`"
                      class="inline-flex items-center gap-1 px-2.5 py-1 text-xs font-semibold text-bps-blue-primary bg-soft-blue hover:bg-bps-blue-primary hover:text-white rounded-lg transition-colors"
                    >
                      <span class="material-symbols-outlined text-sm">visibility</span>
                      <span>Detail</span>
                    </router-link>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- Right Column: Regional Progress per Kecamatan -->
      <div class="space-y-6">
        <div class="bg-surface-white border border-border-default rounded-2xl p-6 elevation-sm">
          <div class="flex justify-between items-center mb-6">
            <h3 class="font-headline text-headline-sm font-bold text-dark-navy flex items-center gap-2">
              <span class="material-symbols-outlined text-slate-secondary">pie_chart</span>
              Progress per Kecamatan
            </h3>
            <span class="px-2 py-0.5 rounded-full text-xs font-bold bg-soft-blue text-bps-blue-primary">
              {{ summary.district_count }} Kecamatan
            </span>
          </div>

          <div class="space-y-4">
            <div v-for="kec in kecamatanProgress" :key="kec.district_code">
              <div class="flex justify-between items-end mb-1.5">
                <span class="font-sans text-body-semibold text-dark-navy">{{ formatDistrictName(kec.district_name) }}</span>
                <span class="font-mono text-mono-data text-slate-secondary">{{ kec.progress_percent }}%</span>
              </div>
              <div class="w-full bg-surface-variant rounded-full h-2 overflow-hidden">
                <div
                  class="h-2 rounded-full transition-all duration-500"
                  :class="districtProgressClass(kec.progress_percent)"
                  :style="{ width: kec.progress_percent + '%' }"
                ></div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue';
import http from '../api/http';
import { confidencePercent, confidenceText, hasMappedCoordinate } from '../utils/businessPresentation';

const summary = ref({
  total_businesses: 0,
  located_count: 0,
  verified_count: 0,
  duplicate_pairs_count: 0,
  district_count: 0,
  district_progress: [] as any[],
  pipeline: {
    ingestion_percent: 0,
    scraping_percent: 0,
    deduplication_percent: 0,
    verification_percent: 0,
    overall_percent: 0,
  },
});

const recentBusinesses = ref<any[]>([]);

const locatedPercentage = computed(() => {
  if (!summary.value.total_businesses) return 0;
  return Math.round((summary.value.located_count / summary.value.total_businesses) * 100);
});

const kecamatanProgress = computed(() => summary.value.district_progress);

function pipelineStageClass(percent: number): string {
  return percent > 0
    ? 'bg-bps-blue-primary text-white border-white'
    : 'bg-surface-white text-slate-secondary border-border-default';
}

function districtProgressClass(percent: number): string {
  if (percent >= 80) return 'bg-bps-green-success';
  if (percent >= 60) return 'bg-bps-blue-primary';
  return 'bg-bps-orange-secondary';
}

function formatDistrictName(name: string): string {
  return name
    .toLocaleLowerCase('id-ID')
    .replace(/(^|\s)\S/g, character => character.toLocaleUpperCase('id-ID'));
}

async function loadData() {
  try {
    const [sumRes, bizRes] = await Promise.all([
      http.get('/dashboard/summary').catch(() => null),
      http.get('/businesses?per_page=5').catch(() => null),
    ]);

    if (sumRes?.data?.data) {
      const d = sumRes.data.data;
      summary.value = {
        total_businesses: d.total_businesses ?? 0,
        located_count: d.location_found ?? d.located_count ?? 0,
        verified_count: d.validated ?? d.verified_count ?? 0,
        duplicate_pairs_count: d.duplicate_candidates ?? d.duplicate_pairs_count ?? 0,
        district_count: d.district_count ?? 0,
        district_progress: Array.isArray(d.district_progress) ? d.district_progress : [],
        pipeline: {
          ingestion_percent: d.pipeline?.ingestion_percent ?? 0,
          scraping_percent: d.pipeline?.scraping_percent ?? 0,
          deduplication_percent: d.pipeline?.deduplication_percent ?? 0,
          verification_percent: d.pipeline?.verification_percent ?? 0,
          overall_percent: d.pipeline?.overall_percent ?? 0,
        },
      };
    }

    if (bizRes?.data?.data) {
      recentBusinesses.value = bizRes.data.data;
    }
  } catch (err) {
    console.error('Error loading dashboard:', err);
  }
}

onMounted(() => {
  loadData();
});
</script>
