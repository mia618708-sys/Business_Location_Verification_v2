<template>
  <Teleport to="body">
    <div class="fixed top-5 right-5 z-[10000] flex flex-col gap-2.5 max-w-sm w-full pointer-events-none px-4 sm:px-0">
      <transition-group name="toast">
        <div
          v-for="toast in toasts"
          :key="toast.id"
          class="pointer-events-auto bg-surface-white rounded-2xl shadow-lg border p-4 flex items-start gap-3.5 transition-all elevation-md"
          :class="[
            toast.type === 'success' ? 'border-pastel-green' :
            toast.type === 'error' ? 'border-error-container' :
            toast.type === 'warning' ? 'border-pastel-orange' :
            'border-primary-fixed-dim/40'
          ]"
        >
          <!-- Icon Pill -->
          <div
            class="w-9 h-9 rounded-xl flex items-center justify-center shrink-0 shadow-2xs"
            :class="[
              toast.type === 'success' ? 'bg-soft-green text-bps-green-success' :
              toast.type === 'error' ? 'bg-error-container text-error' :
              toast.type === 'warning' ? 'bg-soft-orange text-secondary' :
              'bg-soft-blue text-bps-blue-primary'
            ]"
          >
            <span class="material-symbols-outlined text-xl">
              {{
                toast.type === 'success' ? 'check_circle' :
                toast.type === 'error' ? 'error' :
                toast.type === 'warning' ? 'warning' :
                'info'
              }}
            </span>
          </div>

          <!-- Message Body -->
          <div class="flex-1 min-w-0 pt-0.5">
            <h4 v-if="toast.title" class="font-headline text-xs font-bold text-dark-navy">
              {{ toast.title }}
            </h4>
            <p class="font-sans text-xs text-slate-body mt-0.5 leading-snug">
              {{ toast.message }}
            </p>
          </div>

          <!-- Close Button -->
          <button
            @click="remove(toast.id)"
            class="text-slate-secondary hover:text-dark-navy p-1 rounded-lg transition-colors -mt-1 -mr-1"
          >
            <span class="material-symbols-outlined text-base">close</span>
          </button>
        </div>
      </transition-group>
    </div>
  </Teleport>
</template>

<script setup lang="ts">
import { useToast } from '../composables/useToast';

const { toasts, remove } = useToast();
</script>

<style scoped>
.toast-enter-active,
.toast-leave-active {
  transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1);
}
.toast-enter-from {
  opacity: 0;
  transform: translateX(30px) scale(0.95);
}
.toast-leave-to {
  opacity: 0;
  transform: translateY(-12px) scale(0.9);
}
</style>
