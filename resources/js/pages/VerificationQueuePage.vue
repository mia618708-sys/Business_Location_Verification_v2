<template>
  <div class="space-y-6 max-w-6xl mx-auto">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-end gap-4">
      <div>
        <h1 class="font-headline text-headline-lg font-extrabold text-dark-navy tracking-tight">Antrean Verifikasi Lapangan</h1>
        <p class="font-sans text-body-regular text-slate-secondary mt-0.5">
          Daftar usaha dengan kandidat lokasi Google Maps yang siap ditinjau dan diverifikasi langsung oleh Petugas Lapangan BPS.
        </p>
      </div>
      <router-link
        to="/businesses"
        class="inline-flex items-center gap-2 px-4 py-2 bg-bps-blue-primary hover:bg-bps-blue-hover text-white rounded-xl font-sans text-xs font-bold transition-all elevation-sm shadow-xs"
      >
        <span class="material-symbols-outlined text-base">storefront</span>
        <span>Buka Semua Data Usaha</span>
      </router-link>
    </div>

    <div class="bg-surface-white border border-border-default rounded-2xl p-12 text-center elevation-sm">
      <div class="w-16 h-16 rounded-2xl bg-soft-green text-bps-green-success flex items-center justify-center mx-auto mb-4 shadow-xs">
        <span class="material-symbols-outlined text-3xl">task_alt</span>
      </div>
      <h3 class="font-headline text-headline-md font-bold text-dark-navy">Antrean Siap untuk Petugas Lapangan</h3>
      <p class="font-sans text-xs text-slate-secondary mt-1.5 max-w-md mx-auto">
        Petugas lapangan dapat membuka detail usaha, meninjau titik koordinat, lalu menetapkan Valid, Tidak Valid, Tutup Permanen, atau Ambigu setelah pemeriksaan kedua.
      </p>
    </div>
  </div>
</template>

<script setup lang="ts">
// Verification Queue Page
</script>
