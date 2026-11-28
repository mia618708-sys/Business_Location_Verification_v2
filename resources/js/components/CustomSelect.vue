<template>
  <div ref="containerRef" class="relative block text-left shrink-0" :class="[customClass || '']">
    <!-- Trigger Button -->
    <button
      type="button"
      @click="toggleOpen"
      class="w-full inline-flex items-center justify-between gap-2 px-3.5 py-2.5 rounded-xl border text-xs sm:text-sm font-semibold transition-all duration-150 focus:outline-none focus:ring-2 focus:ring-primary/20 select-none"
      :class="[
        isOpen
          ? 'bg-ice-blue border-bps-blue-primary text-bps-blue-primary shadow-xs ring-2 ring-primary/20'
          : hasValue
          ? 'bg-soft-blue/30 border-bps-blue-primary/40 text-bps-blue-primary font-bold hover:bg-soft-blue/50'
          : 'bg-main-background border-border-default text-dark-navy hover:bg-ice-blue hover:border-border-default/80'
      ]"
    >
      <div class="inline-flex items-center gap-1.5 truncate">
        <span v-if="prefixIcon" class="material-symbols-outlined text-base opacity-70 shrink-0">{{ prefixIcon }}</span>
        <span class="truncate">{{ displayLabel }}</span>
      </div>

      <span
        class="material-symbols-outlined text-base text-slate-secondary transition-transform duration-200 shrink-0"
        :class="{ 'rotate-180 text-bps-blue-primary': isOpen }"
      >
        expand_more
      </span>
    </button>

    <!-- Dropdown Menu Popover -->
    <transition
      enter-active-class="transition ease-out duration-100"
      enter-from-class="transform opacity-0 scale-95 -translate-y-1"
      enter-to-class="transform opacity-100 scale-100 translate-y-0"
      leave-active-class="transition ease-in duration-75"
      leave-from-class="transform opacity-100 scale-100 translate-y-0"
      leave-to-class="transform opacity-0 scale-95 -translate-y-1"
    >
      <div
        v-if="isOpen"
        class="absolute left-0 mt-1.5 z-50 min-w-full w-max max-w-xs bg-surface-white border border-border-default rounded-2xl shadow-xl p-1.5 space-y-0.5 elevation-md focus:outline-none max-h-64 overflow-y-auto"
      >
        <button
          v-for="opt in options"
          :key="opt.value"
          type="button"
          @click="selectOption(opt.value)"
          class="w-full text-left px-3 py-2 rounded-xl text-xs font-semibold flex items-center justify-between gap-3 transition-colors select-none"
          :class="[
            isSelected(opt.value)
              ? 'bg-soft-blue text-bps-blue-primary font-bold'
              : 'text-dark-navy hover:bg-ice-blue hover:text-bps-blue-primary'
          ]"
        >
          <span class="truncate">{{ opt.label }}</span>
          <span v-if="isSelected(opt.value)" class="material-symbols-outlined text-sm text-bps-blue-primary font-bold shrink-0">
            check
          </span>
        </button>
      </div>
    </transition>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted, onUnmounted } from 'vue';

export interface SelectOption {
  value: string | number;
  label: string;
  badge?: string;
}

const props = defineProps<{
  modelValue: string | number;
  options: SelectOption[];
  placeholder?: string;
  prefixIcon?: string;
  customClass?: string;
}>();

const emit = defineEmits<{
  (e: 'update:modelValue', val: string | number): void;
  (e: 'change', val: string | number): void;
}>();

const isOpen = ref(false);
const containerRef = ref<HTMLElement | null>(null);

const currentOption = computed(() => {
  return props.options.find(opt => String(opt.value) === String(props.modelValue));
});

const hasValue = computed(() => {
  return props.modelValue !== '' && props.modelValue !== null && props.modelValue !== undefined;
});

const displayLabel = computed(() => {
  if (currentOption.value) {
    return currentOption.value.label;
  }
  return props.placeholder || 'Pilih...';
});

function isSelected(val: string | number): boolean {
  return String(props.modelValue) === String(val);
}

function toggleOpen() {
  isOpen.value = !isOpen.value;
}

function selectOption(val: string | number) {
  emit('update:modelValue', val);
  emit('change', val);
  isOpen.value = false;
}

function handleClickOutside(event: MouseEvent) {
  if (containerRef.value && !containerRef.value.contains(event.target as Node)) {
    isOpen.value = false;
  }
}

function handleKeydown(event: KeyboardEvent) {
  if (event.key === 'Escape' && isOpen.value) {
    isOpen.value = false;
  }
}

onMounted(() => {
  document.addEventListener('click', handleClickOutside);
  document.addEventListener('keydown', handleKeydown);
});

onUnmounted(() => {
  document.removeEventListener('click', handleClickOutside);
  document.removeEventListener('keydown', handleKeydown);
});
</script>
