<template>
  <div class="min-h-screen bg-main-background text-on-surface font-body antialiased">
    <AppLayout v-if="$route.meta.requiresAuth">
      <router-view />
    </AppLayout>
    <router-view v-else />

    <!-- Global Custom Popups & Notification Toast -->
    <GlobalModal />
    <GlobalToast />
  </div>
</template>

<script setup lang="ts">
import AppLayout from './layouts/AppLayout.vue';
import GlobalModal from './components/GlobalModal.vue';
import GlobalToast from './components/GlobalToast.vue';
</script>
