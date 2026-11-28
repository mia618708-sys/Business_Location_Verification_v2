<template>
  <div class="grid gap-3 sm:grid-cols-[48px_minmax(0,1fr)]">
    <div class="flex h-12 w-12 items-center justify-center rounded-xl border border-pastel-blue bg-ice-blue text-bps-blue-primary" aria-hidden="true">
      <span class="material-symbols-outlined text-2xl">{{ icon }}</span>
    </div>
    <div>
      <p class="font-mono text-[10px] font-bold uppercase tracking-widest text-bps-blue-primary">Bagian {{ number }}</p>
      <h2 :id="headingId" class="mt-1 font-headline text-headline-md font-bold tracking-tight text-dark-navy">{{ title }}</h2>
      <p class="mt-1 max-w-3xl text-xs leading-relaxed text-slate-secondary">{{ description }}</p>
    </div>
  </div>
</template>

<script setup lang="ts">
interface Props {
  headingId: string;
  number: string;
  icon: string;
  title: string;
  description: string;
}

defineProps<Props>();
</script>
