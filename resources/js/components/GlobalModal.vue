<template>
  <!-- Backdrop Transition -->
  <Teleport to="body">
    <div
      v-if="modalState.isOpen"
      class="fixed inset-0 z-[9999] flex items-center justify-center p-4 bg-dark-navy/45 backdrop-blur-xs transition-opacity"
      @click.self="handleCancel"
    >
      <!-- Modal Box -->
      <div class="w-full max-w-md bg-surface-white rounded-2xl shadow-2xl border border-border-default overflow-hidden transform transition-all animate-scale-in">
        <div class="p-6">
          <div class="flex items-start gap-4">
            <!-- Icon Badge based on type -->
            <div
              class="w-12 h-12 rounded-2xl flex items-center justify-center shrink-0 shadow-xs"
              :class="[
                modalState.type === 'danger' ? 'bg-error-container text-error' :
                modalState.type === 'success' ? 'bg-soft-green text-bps-green-success' :
                modalState.type === 'warning' ? 'bg-soft-orange text-secondary' :
                'bg-soft-blue text-bps-blue-primary'
              ]"
            >
              <span class="material-symbols-outlined text-2xl">{{ modalState.icon }}</span>
            </div>

            <!-- Content Hierarchy -->
            <div class="flex-1 min-w-0 pt-0.5">
              <h3 class="font-headline text-headline-sm font-bold text-dark-navy tracking-tight">
                {{ modalState.title }}
              </h3>
              <p class="font-sans text-xs text-slate-body mt-1.5 leading-relaxed">
                {{ modalState.message }}
              </p>
            </div>
          </div>
        </div>

        <!-- Footer Action Buttons -->
        <div class="px-6 py-4 bg-ice-blue/70 border-t border-border-default flex items-center justify-end gap-2.5">
          <button
            v-if="modalState.showCancel"
            type="button"
            @click="handleCancel"
            class="px-4 py-2 bg-surface-white border border-border-default rounded-xl font-sans text-xs font-semibold text-slate-body hover:bg-surface-white hover:text-dark-navy transition-colors shadow-2xs"
          >
            {{ modalState.cancelText || 'Batal' }}
          </button>
          <button
            type="button"
            @click="handleConfirm"
            class="px-5 py-2 rounded-xl font-sans text-xs font-bold transition-all shadow-xs flex items-center gap-1.5"
            :class="[
              modalState.type === 'danger'
                ? 'bg-error hover:bg-error/90 text-white'
                : modalState.type === 'success'
                ? 'bg-bps-green-success hover:bg-bps-green-success/90 text-white'
                : modalState.type === 'warning'
                ? 'bg-secondary hover:bg-secondary/90 text-white'
                : 'bg-bps-blue-primary hover:bg-bps-blue-hover text-white'
            ]"
          >
            <span>{{ modalState.confirmText || 'Ya, Lanjutkan' }}</span>
          </button>
        </div>
      </div>
    </div>
  </Teleport>
</template>

<script setup lang="ts">
import { useModal } from '../composables/useModal';

const { modalState, handleConfirm, handleCancel } = useModal();
</script>

<style scoped>
@keyframes scaleIn {
  0% {
    opacity: 0;
    transform: scale(0.95) translateY(4px);
  }
  100% {
    opacity: 1;
    transform: scale(1) translateY(0);
  }
}
.animate-scale-in {
  animation: scaleIn 0.18s cubic-bezier(0.16, 1, 0.3, 1) forwards;
}
</style>
