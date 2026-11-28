<template>
  <span v-if="percentage === null" class="font-headline text-body-semibold text-slate-secondary">
    Belum dinilai
  </span>

  <div v-else class="relative inline-block">
    <button
      ref="trigger"
      type="button"
      class="inline-flex items-center gap-1 rounded-lg px-2 py-1 font-headline text-headline-md font-bold text-bps-green-success hover:bg-soft-green focus:outline-none focus:ring-2 focus:ring-bps-green-success/40"
      :aria-expanded="open"
      :aria-controls="panelId"
      title="Klik untuk melihat alasan nilai confidence"
      @click="toggle"
    >
      <span>{{ confidenceText(value) }}</span>
      <span class="material-symbols-outlined text-base" aria-hidden="true">info</span>
    </button>

    <div
      v-if="open"
      :id="panelId"
      ref="panel"
      role="dialog"
      aria-label="Penjelasan confidence lokasi"
      tabindex="-1"
      class="absolute left-0 top-full z-50 mt-2 w-80 rounded-xl border border-border-default bg-surface-white p-4 text-left shadow-xl"
    >
      <div class="mb-3 flex items-start justify-between gap-3">
        <div>
          <p class="font-headline text-body-semibold text-dark-navy">Mengapa nilainya {{ confidenceText(value) }}?</p>
          <p class="mt-0.5 text-[11px] text-slate-secondary">
            {{ explanation?.provider_label || provenance?.provider_label || 'Sumber belum tersedia' }}
            <span v-if="explanation?.scoring_version"> · {{ explanation.scoring_version }}</span>
          </p>
        </div>
        <button
          type="button"
          class="rounded-md p-1 text-slate-secondary hover:bg-ice-blue hover:text-dark-navy focus:outline-none focus:ring-2 focus:ring-primary/30"
          aria-label="Tutup penjelasan confidence"
          @click="close(true)"
        >
          <span class="material-symbols-outlined text-base" aria-hidden="true">close</span>
        </button>
      </div>

      <div class="space-y-2">
        <div v-for="component in explanation?.components || []" :key="component.key">
          <div class="mb-1 flex justify-between gap-3 text-[11px]">
            <span class="text-slate-body">{{ component.label }}</span>
            <span class="font-mono font-bold text-dark-navy">{{ Number(component.value || 0).toFixed(1) }}/{{ component.maximum }}</span>
          </div>
          <div class="h-1.5 overflow-hidden rounded-full bg-surface-variant">
            <div
              class="h-full rounded-full bg-bps-blue-primary"
              :style="{ width: componentWidth(component.value, component.maximum) + '%' }"
            ></div>
          </div>
        </div>
      </div>

      <ul v-if="explanation?.reasons?.length" class="mt-3 space-y-1 border-t border-border-default pt-3">
        <li v-for="reason in explanation.reasons" :key="reason.code" class="flex gap-1.5 text-[11px] text-slate-body">
          <span class="material-symbols-outlined mt-px text-sm text-bps-green-success" aria-hidden="true">check_circle</span>
          <span>{{ reason.label || reasonLabel(reason.code) }}</span>
        </li>
      </ul>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed, nextTick, onMounted, onUnmounted, ref } from 'vue';
import { confidencePercent, confidenceText, reasonLabel } from '../utils/businessPresentation';

interface ConfidenceComponent {
  key: string;
  label: string;
  value: number;
  maximum: number;
}

interface ConfidenceReason {
  code: string;
  label?: string;
}

interface ConfidenceExplanation {
  total: number;
  components: ConfidenceComponent[];
  reasons: ConfidenceReason[];
  scoring_version?: string | null;
  provider_label?: string | null;
}

const props = defineProps<{
  value: unknown;
  explanation?: ConfidenceExplanation | null;
  provenance?: Record<string, any> | null;
}>();

const open = ref(false);
const trigger = ref<HTMLButtonElement | null>(null);
const panel = ref<HTMLElement | null>(null);
const panelId = `confidence-popover-${Math.random().toString(36).slice(2)}`;
const percentage = computed(() => confidencePercent(props.value));

function componentWidth(value: unknown, maximum: unknown): number {
  const numericValue = Number(value);
  const numericMaximum = Number(maximum);
  if (!Number.isFinite(numericValue) || !Number.isFinite(numericMaximum) || numericMaximum <= 0) return 0;

  return Math.min(100, Math.max(0, (numericValue / numericMaximum) * 100));
}

async function toggle(): Promise<void> {
  open.value = !open.value;
  if (open.value) {
    await nextTick();
    panel.value?.focus();
  }
}

function close(returnFocus = false): void {
  open.value = false;
  if (returnFocus) {
    nextTick(() => trigger.value?.focus());
  }
}

function handleDocumentClick(event: MouseEvent): void {
  const target = event.target as Node;
  if (open.value && !panel.value?.contains(target) && !trigger.value?.contains(target)) {
    close();
  }
}

function handleDocumentKeydown(event: KeyboardEvent): void {
  if (event.key === 'Escape' && open.value) {
    close(true);
  }
}

onMounted(() => {
  document.addEventListener('click', handleDocumentClick);
  document.addEventListener('keydown', handleDocumentKeydown);
});

onUnmounted(() => {
  document.removeEventListener('click', handleDocumentClick);
  document.removeEventListener('keydown', handleDocumentKeydown);
});
</script>
