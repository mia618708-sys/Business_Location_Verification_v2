<template>
  <div class="space-y-6 max-w-7xl mx-auto pb-12">
    <!-- Header Page Section -->
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 bg-surface-white border border-border-default rounded-2xl p-6 elevation-sm">
      <div class="space-y-1">
        <div class="flex items-center gap-2.5">
          <div class="w-10 h-10 rounded-xl bg-pastel-orange/20 text-secondary flex items-center justify-center">
            <span class="material-symbols-outlined text-2xl">military_tech</span>
          </div>
          <div>
            <h1 class="font-headline text-headline-lg font-bold text-dark-navy">Leaderboard & Versus Arena</h1>
            <p class="font-sans text-xs text-slate-secondary">
              Peringkat produktivitas operator, podium kehormatan, dan arena komparasi head-to-head.
            </p>
          </div>
        </div>
      </div>

      <!-- Period Selector Filter -->
      <div class="flex items-center gap-1 bg-ice-blue p-1.5 rounded-xl border border-border-default text-xs font-bold self-start lg:self-auto">
        <button
          v-for="opt in [{ label: '7 Hari', days: 7 }, { label: '30 Hari', days: 30 }, { label: 'Semua Waktu', days: 0 }]"
          :key="opt.days"
          @click="changePerformancePeriod(opt.days)"
          class="px-3.5 py-1.5 rounded-lg transition-all"
          :class="performanceDays === opt.days ? 'bg-bps-blue-primary text-white shadow-xs' : 'text-slate-secondary hover:text-dark-navy'"
        >
          {{ opt.label }}
        </button>
      </div>
    </div>

    <!-- Loading State -->
    <div v-if="loading" class="bg-surface-white border border-border-default rounded-2xl p-12 text-center elevation-sm">
      <span class="material-symbols-outlined text-3xl text-bps-blue-primary animate-spin mb-2">progress_activity</span>
      <h3 class="font-headline text-sm font-bold text-dark-navy">Memuat Data Peringkat & Skor XP...</h3>
    </div>

    <div v-else class="space-y-6">
      <!-- 🏆 Leaderboard Podium (Top 3) -->
      <div v-if="leaderboard.length >= 1" class="bg-gradient-to-b from-dark-navy to-[#0F2942] text-white border border-slate-700/60 rounded-3xl p-6 sm:p-8 shadow-xl space-y-6">
        <div class="text-center space-y-1">
          <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-pastel-orange/20 text-pastel-orange border border-pastel-orange/30 uppercase tracking-wider">
            ★ Podium Kehormatan Operator
          </span>
          <h2 class="font-headline text-xl sm:text-2xl font-black tracking-tight text-white">Leaderboard Surveyor Kota Palu</h2>
        </div>

        <!-- 3 Pillars Podium -->
        <div class="grid grid-cols-3 gap-2 sm:gap-4 max-w-2xl mx-auto items-end pt-4">
          <!-- 2nd Place (Silver) -->
          <div v-if="leaderboard[1]" class="flex flex-col items-center text-center space-y-2">
            <div class="relative">
              <div class="w-14 h-14 sm:w-16 sm:h-16 rounded-2xl bg-slate-300 text-dark-navy font-black text-xl flex items-center justify-center border-2 border-white shadow-lg">
                {{ leaderboard[1].name.charAt(0).toUpperCase() }}
              </div>
              <span class="absolute -top-2.5 -right-1 text-xl">🥈</span>
            </div>
            <p class="font-headline font-bold text-xs sm:text-sm text-white truncate max-w-[110px]">{{ leaderboard[1].name }}</p>
            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-400/20 text-slate-200 border border-slate-400/30">
              {{ leaderboard[1].xp.toLocaleString('id-ID') }} XP
            </span>
            <div class="w-full bg-slate-600/50 rounded-t-xl h-24 flex items-center justify-center font-headline font-black text-slate-300 text-lg border-t border-slate-400/30">
              #2
            </div>
          </div>
          <div v-else class="hidden sm:block"></div>

          <!-- 1st Place (Gold - Taller) -->
          <div v-if="leaderboard[0]" class="flex flex-col items-center text-center space-y-2">
            <div class="relative">
              <div class="w-16 h-16 sm:w-20 sm:h-20 rounded-2xl bg-gradient-to-tr from-amber-400 to-yellow-300 text-dark-navy font-black text-2xl flex items-center justify-center border-4 border-amber-200 shadow-2xl animate-pulse">
                {{ leaderboard[0].name.charAt(0).toUpperCase() }}
              </div>
              <span class="absolute -top-3.5 -right-1 text-2xl">👑</span>
            </div>
            <p class="font-headline font-bold text-sm sm:text-base text-amber-200 truncate max-w-[130px]">{{ leaderboard[0].name }}</p>
            <span class="px-2.5 py-0.5 rounded-full text-[10px] sm:text-xs font-bold bg-amber-400/20 text-amber-300 border border-amber-400/40">
              {{ leaderboard[0].xp.toLocaleString('id-ID') }} XP
            </span>
            <div class="w-full bg-gradient-to-t from-amber-600/40 to-amber-500/60 rounded-t-xl h-36 flex items-center justify-center font-headline font-black text-amber-300 text-2xl border-t border-amber-400/50">
              #1
            </div>
          </div>

          <!-- 3rd Place (Bronze) -->
          <div v-if="leaderboard[2]" class="flex flex-col items-center text-center space-y-2">
            <div class="relative">
              <div class="w-14 h-14 sm:w-16 sm:h-16 rounded-2xl bg-amber-700/80 text-amber-100 font-black text-xl flex items-center justify-center border-2 border-amber-600 shadow-lg">
                {{ leaderboard[2].name.charAt(0).toUpperCase() }}
              </div>
              <span class="absolute -top-2.5 -right-1 text-xl">🥉</span>
            </div>
            <p class="font-headline font-bold text-xs sm:text-sm text-white truncate max-w-[110px]">{{ leaderboard[2].name }}</p>
            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-800/30 text-amber-200 border border-amber-700/40">
              {{ leaderboard[2].xp.toLocaleString('id-ID') }} XP
            </span>
            <div class="w-full bg-amber-900/40 rounded-t-xl h-16 flex items-center justify-center font-headline font-black text-amber-400 text-base border-t border-amber-700/30">
              #3
            </div>
          </div>
          <div v-else class="hidden sm:block"></div>
        </div>
      </div>

      <!-- ⚔️ 1-vs-1 VERSUS BATTLE ARENA -->
      <div class="bg-surface-white border border-border-default rounded-3xl p-6 sm:p-8 elevation-sm space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-border-default pb-4">
          <div class="flex items-center gap-2">
            <span class="text-2xl">⚔️</span>
            <div>
              <h3 class="font-headline text-headline-md font-black text-dark-navy">Head-to-Head Versus Battle</h3>
              <p class="font-sans text-xs text-slate-secondary">Bandingkan metrik kinerja 2 operator secara langsung.</p>
            </div>
          </div>

          <!-- Selector Fighters -->
          <div class="flex items-center gap-2 flex-wrap">
            <select
              v-model="fighterAId"
              class="px-3 py-1.5 text-xs bg-ice-blue border border-border-default rounded-xl font-bold text-dark-navy focus:ring-1 focus:ring-bps-blue-primary"
            >
              <option v-for="user in leaderboard" :key="user.id" :value="user.id">
                🔵 {{ user.name }} ({{ user.xp }} XP)
              </option>
            </select>

            <span class="font-headline font-black text-xs text-secondary px-1">VS</span>

            <select
              v-model="fighterBId"
              class="px-3 py-1.5 text-xs bg-soft-orange/40 border border-pastel-orange rounded-xl font-bold text-dark-navy focus:ring-1 focus:ring-secondary"
            >
              <option v-for="user in leaderboard" :key="user.id" :value="user.id">
                🟠 {{ user.name }} ({{ user.xp }} XP)
              </option>
            </select>
          </div>
        </div>

        <div v-if="fighterA && fighterB" class="space-y-6">
          <!-- Fighter Banner Cards -->
          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <!-- Fighter A Card -->
            <div
              class="p-5 rounded-2xl border-2 transition-all relative overflow-hidden"
              :class="fighterA.xp >= fighterB.xp ? 'bg-soft-blue/30 border-bps-blue-primary shadow-sm' : 'bg-surface-white border-border-default'"
            >
              <div class="flex items-center justify-between mb-3">
                <div class="flex items-center gap-3">
                  <div class="w-12 h-12 rounded-2xl bg-bps-blue-primary text-white font-black text-lg flex items-center justify-center shadow-xs">
                    {{ fighterA.name.charAt(0).toUpperCase() }}
                  </div>
                  <div>
                    <h4 class="font-headline font-bold text-sm text-dark-navy">{{ fighterA.name }}</h4>
                    <span class="inline-block px-2 py-0.5 rounded-full text-[10px] font-bold bg-soft-blue text-bps-blue-primary border border-primary-fixed-dim/40">
                      {{ fighterA.tier.badge }} {{ fighterA.tier.name }}
                    </span>
                  </div>
                </div>

                <div class="text-right">
                  <p class="font-headline text-2xl font-black text-bps-blue-primary">{{ fighterA.xp.toLocaleString('id-ID') }}</p>
                  <span class="text-[10px] font-bold text-slate-secondary uppercase">Total XP</span>
                </div>
              </div>

              <!-- Win status pill -->
              <div v-if="fighterA.xp > fighterB.xp" class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-soft-green text-bps-green-success border border-pastel-green">
                <span class="material-symbols-outlined text-xs">military_tech</span>
                <span>Unggul +{{ (fighterA.xp - fighterB.xp).toLocaleString('id-ID') }} XP</span>
              </div>
            </div>

            <!-- Fighter B Card -->
            <div
              class="p-5 rounded-2xl border-2 transition-all relative overflow-hidden"
              :class="fighterB.xp >= fighterA.xp ? 'bg-soft-orange/30 border-secondary shadow-sm' : 'bg-surface-white border-border-default'"
            >
              <div class="flex items-center justify-between mb-3">
                <div class="flex items-center gap-3">
                  <div class="w-12 h-12 rounded-2xl bg-secondary text-white font-black text-lg flex items-center justify-center shadow-xs">
                    {{ fighterB.name.charAt(0).toUpperCase() }}
                  </div>
                  <div>
                    <h4 class="font-headline font-bold text-sm text-dark-navy">{{ fighterB.name }}</h4>
                    <span class="inline-block px-2 py-0.5 rounded-full text-[10px] font-bold bg-soft-orange text-secondary border border-pastel-orange">
                      {{ fighterB.tier.badge }} {{ fighterB.tier.name }}
                    </span>
                  </div>
                </div>

                <div class="text-right">
                  <p class="font-headline text-2xl font-black text-secondary">{{ fighterB.xp.toLocaleString('id-ID') }}</p>
                  <span class="text-[10px] font-bold text-slate-secondary uppercase">Total XP</span>
                </div>
              </div>

              <!-- Win status pill -->
              <div v-if="fighterB.xp > fighterA.xp" class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-soft-green text-bps-green-success border border-pastel-green">
                <span class="material-symbols-outlined text-xs">military_tech</span>
                <span>Unggul +{{ (fighterB.xp - fighterA.xp).toLocaleString('id-ID') }} XP</span>
              </div>
            </div>
          </div>

          <!-- Comparative Attribute Bars -->
          <div class="space-y-3 bg-ice-blue/40 border border-border-default rounded-2xl p-5">
            <h4 class="font-headline text-xs font-bold text-dark-navy uppercase tracking-wider mb-4">
              Perbandingan Metrik Aksi Langsung
            </h4>

            <!-- Category 1: Field Verification -->
            <div class="space-y-1">
              <div class="flex justify-between text-xs font-bold text-dark-navy">
                <span class="text-bps-blue-primary">{{ fighterA.metrics.verifications }} Verifikasi</span>
                <span class="text-slate-secondary font-medium">Verifikasi Lapangan (100 XP)</span>
                <span class="text-secondary">{{ fighterB.metrics.verifications }} Verifikasi</span>
              </div>
              <div class="flex h-3 rounded-full bg-slate-200 overflow-hidden">
                <div
                  class="bg-bps-blue-primary transition-all duration-500"
                  :style="{ width: calcRatio(fighterA.metrics.verifications, fighterB.metrics.verifications).a + '%' }"
                ></div>
                <div
                  class="bg-secondary transition-all duration-500"
                  :style="{ width: calcRatio(fighterA.metrics.verifications, fighterB.metrics.verifications).b + '%' }"
                ></div>
              </div>
            </div>

            <!-- Category 2: Duplicate Merge -->
            <div class="space-y-1">
              <div class="flex justify-between text-xs font-bold text-dark-navy">
                <span class="text-bps-blue-primary">{{ fighterA.metrics.merges }} Merge</span>
                <span class="text-slate-secondary font-medium">Resolusi Duplikat Usaha (30 XP)</span>
                <span class="text-secondary">{{ fighterB.metrics.merges }} Merge</span>
              </div>
              <div class="flex h-3 rounded-full bg-slate-200 overflow-hidden">
                <div
                  class="bg-bps-blue-primary transition-all duration-500"
                  :style="{ width: calcRatio(fighterA.metrics.merges, fighterB.metrics.merges).a + '%' }"
                ></div>
                <div
                  class="bg-secondary transition-all duration-500"
                  :style="{ width: calcRatio(fighterA.metrics.merges, fighterB.metrics.merges).b + '%' }"
                ></div>
              </div>
            </div>

            <!-- Category 3: Scraping Actions -->
            <div class="space-y-1">
              <div class="flex justify-between text-xs font-bold text-dark-navy">
                <span class="text-bps-blue-primary">{{ fighterA.metrics.scraping }} Spasial</span>
                <span class="text-slate-secondary font-medium">Scraping Koordinat Google Maps (10 XP)</span>
                <span class="text-secondary">{{ fighterB.metrics.scraping }} Spasial</span>
              </div>
              <div class="flex h-3 rounded-full bg-slate-200 overflow-hidden">
                <div
                  class="bg-bps-blue-primary transition-all duration-500"
                  :style="{ width: calcRatio(fighterA.metrics.scraping, fighterB.metrics.scraping).a + '%' }"
                ></div>
                <div
                  class="bg-secondary transition-all duration-500"
                  :style="{ width: calcRatio(fighterA.metrics.scraping, fighterB.metrics.scraping).b + '%' }"
                ></div>
              </div>
            </div>

            <!-- Category 4: Dataset Imports -->
            <div class="space-y-1">
              <div class="flex justify-between text-xs font-bold text-dark-navy">
                <span class="text-bps-blue-primary">{{ fighterA.metrics.imports }} Batch</span>
                <span class="text-slate-secondary font-medium">Import & Validasi Dataset (150 XP)</span>
                <span class="text-secondary">{{ fighterB.metrics.imports }} Batch</span>
              </div>
              <div class="flex h-3 rounded-full bg-slate-200 overflow-hidden">
                <div
                  class="bg-bps-blue-primary transition-all duration-500"
                  :style="{ width: calcRatio(fighterA.metrics.imports, fighterB.metrics.imports).a + '%' }"
                ></div>
                <div
                  class="bg-secondary transition-all duration-500"
                  :style="{ width: calcRatio(fighterA.metrics.imports, fighterB.metrics.imports).b + '%' }"
                ></div>
              </div>
            </div>

            <!-- Category 5: Logins (0 XP) -->
            <div class="space-y-1">
              <div class="flex justify-between text-xs font-bold text-dark-navy">
                <span class="text-bps-blue-primary">{{ fighterA.metrics.logins }} Sesi</span>
                <span class="text-slate-secondary font-medium">Sesi Login / Kehadiran (0 XP / Non-Poin)</span>
                <span class="text-secondary">{{ fighterB.metrics.logins }} Sesi</span>
              </div>
              <div class="flex h-3 rounded-full bg-slate-200 overflow-hidden">
                <div
                  class="bg-bps-blue-primary transition-all duration-500"
                  :style="{ width: calcRatio(fighterA.metrics.logins, fighterB.metrics.logins).a + '%' }"
                ></div>
                <div
                  class="bg-secondary transition-all duration-500"
                  :style="{ width: calcRatio(fighterA.metrics.logins, fighterB.metrics.logins).b + '%' }"
                ></div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- 📊 FULL LEADERBOARD TABLE -->
      <div class="bg-surface-white border border-border-default rounded-3xl overflow-hidden elevation-sm">
        <div class="p-5 border-b border-border-default flex items-center justify-between">
          <div class="flex items-center gap-2">
            <span class="material-symbols-outlined text-bps-blue-primary text-xl">leaderboard</span>
            <h3 class="font-headline text-headline-sm font-bold text-dark-navy">Tabel Peringkat Kinerja Semua Operator</h3>
          </div>
          <span class="text-xs text-slate-secondary font-bold">{{ leaderboard.length }} Operator Terdata</span>
        </div>

        <div class="overflow-x-auto">
          <table class="w-full text-left border-collapse font-sans text-xs">
            <thead>
              <tr class="bg-ice-blue border-b border-border-default">
                <th class="py-3 px-4 uppercase text-slate-secondary font-bold text-[10px] w-16 text-center">Rank</th>
                <th class="py-3 px-4 uppercase text-slate-secondary font-bold text-[10px]">Operator</th>
                <th class="py-3 px-4 uppercase text-slate-secondary font-bold text-[10px]">Tier Pangkat</th>
                <th class="py-3 px-4 uppercase text-slate-secondary font-bold text-[10px] text-center">Verifikasi</th>
                <th class="py-3 px-4 uppercase text-slate-secondary font-bold text-[10px] text-center">Merge Duplikat</th>
                <th class="py-3 px-4 uppercase text-slate-secondary font-bold text-[10px] text-center">Scraping Ingest</th>
                <th class="py-3 px-4 uppercase text-slate-secondary font-bold text-[10px] text-center">Total Log</th>
                <th class="py-3 px-4 uppercase text-slate-secondary font-bold text-[10px] text-right">Total XP</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-border-default">
              <tr
                v-for="user in leaderboard"
                :key="user.id"
                class="hover:bg-ice-blue/40 transition-colors"
              >
                <!-- Rank # -->
                <td class="py-3 px-4 text-center font-headline font-black">
                  <span v-if="user.rank === 1" class="text-lg">🥇</span>
                  <span v-else-if="user.rank === 2" class="text-lg">🥈</span>
                  <span v-else-if="user.rank === 3" class="text-lg">🥉</span>
                  <span v-else class="text-slate-secondary">#{{ user.rank }}</span>
                </td>

                <!-- Operator -->
                <td class="py-3 px-4">
                  <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-xl bg-bps-blue-primary text-white font-bold flex items-center justify-center text-xs shadow-xs">
                      {{ user.name.charAt(0).toUpperCase() }}
                    </div>
                    <div>
                      <p class="font-bold text-dark-navy">{{ user.name }}</p>
                      <p class="text-[10px] text-slate-secondary">{{ user.email }}</p>
                    </div>
                  </div>
                </td>

                <!-- Tier -->
                <td class="py-3 px-4">
                  <span
                    class="px-2.5 py-1 rounded-full text-[10px] font-bold border inline-flex items-center gap-1"
                    :style="{ color: user.tier.color, backgroundColor: user.tier.bg, borderColor: user.tier.color + '40' }"
                  >
                    <span>{{ user.tier.badge }}</span>
                    <span>{{ user.tier.name }}</span>
                  </span>
                </td>

                <!-- Verifications -->
                <td class="py-3 px-4 text-center font-bold text-dark-navy">
                  {{ user.metrics.verifications.toLocaleString('id-ID') }}
                </td>

                <!-- Merge Duplicates -->
                <td class="py-3 px-4 text-center font-bold text-dark-navy">
                  {{ user.metrics.merges.toLocaleString('id-ID') }}
                </td>

                <!-- Scraping -->
                <td class="py-3 px-4 text-center font-mono text-slate-secondary">
                  {{ user.metrics.scraping.toLocaleString('id-ID') }}
                </td>

                <!-- Total Actions -->
                <td class="py-3 px-4 text-center font-mono text-slate-secondary">
                  {{ user.total_actions.toLocaleString('id-ID') }}
                </td>

                <!-- XP -->
                <td class="py-3 px-4 text-right">
                  <span class="font-headline font-black text-sm text-bps-blue-primary">
                    {{ user.xp.toLocaleString('id-ID') }} XP
                  </span>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- 📖 PANDUAN PERHITUNGAN XP & PANGKAT OPERATOR -->
      <div class="bg-surface-white border border-border-default rounded-3xl p-6 sm:p-8 elevation-sm space-y-4">
        <div class="flex items-center gap-2">
          <span class="material-symbols-outlined text-bps-blue-primary text-xl">menu_book</span>
          <h3 class="font-headline text-headline-sm font-bold text-dark-navy">Panduan & Bobot Penilaian Poin XP</h3>
        </div>
        <p class="text-xs font-sans text-slate-secondary">
          Poin XP dihitung secara otomatis berdasarkan kontribusi data riil operator. Sesi login/logout <b>tidak memberikan poin</b> untuk menjaga keadilan kompetisi.
        </p>

        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-3 text-xs">
          <div class="p-3.5 bg-ice-blue rounded-2xl border border-border-default space-y-1">
            <span class="text-bps-green-success font-black text-sm block">📍 +100 XP / Data</span>
            <p class="font-bold text-dark-navy">Verifikasi Lapangan</p>
            <p class="text-[11px] text-slate-secondary">Aksi peninjauan lapangan atau verifikasi keabsahan lokasi usaha.</p>
          </div>

          <div class="p-3.5 bg-ice-blue rounded-2xl border border-border-default space-y-1">
            <span class="text-purple-600 font-black text-sm block">📥 +150 XP / Batch</span>
            <p class="font-bold text-dark-navy">Import Dataset Master</p>
            <p class="text-[11px] text-slate-secondary">Unggah & komit data baru ke database master BPS Kota Palu.</p>
          </div>

          <div class="p-3.5 bg-ice-blue rounded-2xl border border-border-default space-y-1">
            <span class="text-secondary font-black text-sm block">📑 +30 XP / Data</span>
            <p class="font-bold text-dark-navy">Merge Duplikasi</p>
            <p class="text-[11px] text-slate-secondary">Pembersihan dan resolusi data ganda di sistem.</p>
          </div>

          <div class="p-3.5 bg-ice-blue rounded-2xl border border-border-default space-y-1">
            <span class="text-bps-blue-primary font-black text-sm block">🗺️ +10 XP / Batch</span>
            <p class="font-bold text-dark-navy">Scraping Ingest</p>
            <p class="text-[11px] text-slate-secondary">Pencarian & ekstraksi koordinat pin via in-page scraper.</p>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue';
import http from '../api/http';

const loading = ref(true);
const performanceDays = ref(30);
const leaderboard = ref<any[]>([]);
const fighterAId = ref<number | null>(null);
const fighterBId = ref<number | null>(null);

const fighterA = computed(() => leaderboard.value.find(u => u.id === fighterAId.value));
const fighterB = computed(() => leaderboard.value.find(u => u.id === fighterBId.value));

async function loadLeaderboard() {
  loading.value = true;
  try {
    const res = await http.get('/leaderboard', {
      params: { days: performanceDays.value },
    });
    if (res.data?.data?.leaderboard) {
      leaderboard.value = res.data.data.leaderboard;
      if (leaderboard.value.length >= 2) {
        fighterAId.value = leaderboard.value[0].id;
        fighterBId.value = leaderboard.value[1].id;
      } else if (leaderboard.value.length === 1) {
        fighterAId.value = leaderboard.value[0].id;
      }
    }
  } catch (err) {
    console.error('Error loading leaderboard:', err);
  } finally {
    loading.value = false;
  }
}

function changePerformancePeriod(days: number) {
  performanceDays.value = days;
  loadLeaderboard();
}

function calcRatio(valA: number, valB: number) {
  const sum = valA + valB;
  if (sum === 0) return { a: 50, b: 50 };
  const a = Math.round((valA / sum) * 100);
  return { a, b: 100 - a };
}

onMounted(() => {
  loadLeaderboard();
});
</script>
