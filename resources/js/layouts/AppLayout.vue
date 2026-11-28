<template>
  <div class="min-h-screen bg-main-background text-on-surface font-body flex antialiased selection:bg-bps-blue-primary/15 selection:text-bps-blue-primary">
    <!-- Desktop SideNavBar -->
    <aside class="hidden md:flex flex-col h-screen fixed left-0 top-0 w-sidebar-width bg-main-background border-r border-border-default z-50 shrink-0">
      <!-- App Header / Logo -->
      <div class="h-16 px-5 border-b border-border-default flex items-center gap-3 bg-surface-white/60 backdrop-blur-sm">
        <img src="/images/palu_recovery_icon.svg" alt="Logo Palu Recovery" class="w-10 h-10 object-contain drop-shadow-xs" />
        <div class="min-w-0">
          <h1 class="font-headline text-headline-sm font-extrabold text-bps-blue-primary tracking-tight truncate">BPS Kota Palu</h1>
          <p class="font-sans text-label-meta text-slate-secondary">Recovery &amp; Verifikasi</p>
        </div>
      </div>

      <!-- Navigation Links -->
      <nav class="flex-1 overflow-y-auto py-4 px-3 space-y-1">
        <router-link
          v-for="item in navItems"
          :key="item.to"
          :to="item.to"
          class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition-all duration-200 group relative"
          :class="[
            isCurrentRoute(item.to)
              ? 'bg-soft-blue text-bps-blue-primary font-bold shadow-xs'
              : 'text-slate-secondary hover:text-dark-navy hover:bg-ice-blue'
          ]"
        >
          <span
            class="material-symbols-outlined text-xl transition-transform group-hover:scale-110"
            :class="[isCurrentRoute(item.to) ? 'filled text-bps-blue-primary' : 'text-slate-secondary group-hover:text-bps-blue-primary']"
          >
            {{ item.icon }}
          </span>
          <span class="text-body-semibold">{{ item.label }}</span>
          <span
            v-if="item.badge"
            class="ml-auto px-2 py-0.5 text-label-meta rounded-full font-bold"
            :class="[
              isCurrentRoute(item.to)
                ? 'bg-bps-blue-primary text-white'
                : 'bg-surface-variant text-bps-blue-primary'
            ]"
          >
            {{ item.badge }}
          </span>
        </router-link>
      </nav>

      <!-- User footer / Logout -->
      <div class="p-3 border-t border-border-default bg-surface-white/60">
        <div class="flex items-center gap-3 px-3 py-2.5 rounded-xl bg-ice-blue border border-border-default/70">
          <div
            class="w-8 h-8 rounded-full flex items-center justify-center font-bold text-xs shadow-xs text-white"
            :class="[
              userRole.toLowerCase().includes('admin') ? 'bg-bps-blue-primary' :
              userRole.toLowerCase().includes('supervisor') ? 'bg-secondary' :
              userRole.toLowerCase().includes('operator') ? 'bg-bps-green-success' :
              'bg-bps-blue-hover'
            ]"
          >
            {{ userInitial }}
          </div>
          <div class="flex-1 min-w-0">
            <p class="text-body-semibold text-dark-navy truncate font-sans text-xs">{{ userName }}</p>
            <span
              class="inline-block px-1.5 py-0.5 text-[9.5px] font-bold uppercase rounded border mt-0.5"
              :class="[
                userRole.toLowerCase().includes('admin') ? 'bg-soft-blue text-bps-blue-primary border-primary-fixed-dim/40' :
                userRole.toLowerCase().includes('supervisor') ? 'bg-soft-orange text-secondary border-pastel-orange' :
                userRole.toLowerCase().includes('operator') ? 'bg-soft-green text-bps-green-success border-pastel-green' :
                'bg-surface-variant text-slate-secondary border-border-default'
              ]"
            >
              {{ userRole }}
            </span>
          </div>
          <button
            @click="handleLogout"
            title="Keluar dari sistem"
            class="p-1.5 text-slate-secondary hover:text-error hover:bg-error-container/40 rounded-lg transition-colors"
          >
            <span class="material-symbols-outlined text-lg">logout</span>
          </button>
        </div>
      </div>
    </aside>

    <!-- Main Content Container -->
    <div class="flex-1 ml-0 md:ml-sidebar-width min-w-0 flex flex-col min-h-screen">
      <!-- Sticky TopAppBar -->
      <header class="h-header-height sticky top-0 z-40 bg-surface-white/90 backdrop-blur-md border-b border-border-default elevation-sm flex justify-between items-center px-6">
        <div class="flex items-center gap-4">
          <!-- Mobile Menu Trigger -->
          <button @click="mobileMenuOpen = !mobileMenuOpen" class="md:hidden text-slate-secondary p-2 rounded-lg hover:bg-ice-blue">
            <span class="material-symbols-outlined">menu</span>
          </button>
          <div>
            <h2 class="font-headline text-headline-md font-bold text-dark-navy hidden sm:block">{{ pageTitle }}</h2>
            <h2 class="font-headline text-headline-sm font-bold text-dark-navy sm:hidden">{{ pageTitle }}</h2>
          </div>
        </div>

        <div class="flex items-center gap-3">
          <!-- Scraper Quick Action -->
          <router-link
            v-if="authStore.hasPermission('scraping.run')"
            to="/scraper-assistant"
            class="hidden sm:inline-flex items-center gap-2 px-3 py-1.5 rounded-xl text-body-semibold bg-soft-orange text-secondary border border-secondary-container/40 hover:bg-secondary-container hover:text-white transition-all shadow-xs"
          >
            <span class="material-symbols-outlined text-base">travel_explore</span>
            <span>Scraper Bridge</span>
          </router-link>

          <!-- Import Quick Action -->
          <router-link
            v-if="authStore.hasPermission('imports.manage')"
            to="/imports"
            class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-xl text-body-semibold bg-bps-blue-primary text-white hover:bg-bps-blue-hover transition-all shadow-xs"
          >
            <span class="material-symbols-outlined text-base">upload_file</span>
            <span>Import Excel</span>
          </router-link>
        </div>
      </header>

      <!-- Mobile Drawer Nav -->
      <div v-if="mobileMenuOpen" class="fixed inset-0 z-50 md:hidden bg-dark-navy/40 backdrop-blur-xs flex" @click.self="mobileMenuOpen = false">
        <div class="w-64 bg-surface-white h-full shadow-2xl flex flex-col p-4">
          <div class="flex items-center justify-between pb-4 border-b border-border-default">
            <div class="flex items-center gap-2">
              <img src="/Lambang_Badan_Pusat_Statistik_(BPS)_Indonesia.svg" alt="Logo" class="w-7 h-7" />
              <span class="font-headline font-bold text-bps-blue-primary text-sm">BPS Kota Palu</span>
            </div>
            <button @click="mobileMenuOpen = false" class="text-slate-secondary p-1">
              <span class="material-symbols-outlined">close</span>
            </button>
          </div>
          <nav class="flex-1 py-4 space-y-1 overflow-y-auto">
            <router-link
              v-for="item in navItems"
              :key="item.to"
              :to="item.to"
              @click="mobileMenuOpen = false"
              class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-body-semibold"
              :class="[
                isCurrentRoute(item.to)
                  ? 'bg-soft-blue text-bps-blue-primary font-bold'
                  : 'text-slate-secondary hover:bg-ice-blue'
              ]"
            >
              <span class="material-symbols-outlined">{{ item.icon }}</span>
              <span>{{ item.label }}</span>
            </router-link>
          </nav>
        </div>
      </div>

      <!-- Page View Content Slot -->
      <main class="flex-1 p-6 md:p-8 overflow-y-auto">
        <slot />
      </main>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { useAuthStore } from '../stores/auth';
import { useModal } from '../composables/useModal';
import { useToast } from '../composables/useToast';
import { filterPermittedItems, type PermissionKey } from '../utils/permissions';

const route = useRoute();
const router = useRouter();
const authStore = useAuthStore();
const modal = useModal();
const toast = useToast();

const currentUser = computed(() => authStore.user.value || authStore.state.user);
const userName = computed(() => currentUser.value?.name || (authStore.loading.value ? 'Memuat...' : 'Pengguna'));
const userRole = computed(() => currentUser.value?.role_label || (currentUser.value?.role ? currentUser.value.role.toUpperCase() : 'User'));
const userInitial = computed(() => (userName.value.charAt(0) || '•').toUpperCase());

onMounted(() => {
  authStore.fetchUser();
});

const pageTitle = computed(() => {
  switch (route.name) {
    case 'dashboard': return 'Dashboard / Ringkasan';
    case 'businesses': return 'Daftar Data Usaha Kota Palu';
    case 'business-detail': return 'Detail Usaha & Verifikasi Lapangan';
    case 'imports': return 'Import Data Usaha & Ingest Pipeline';
    case 'duplicates': return 'Review Deteksi Duplikasi Usaha';
    case 'map-explorer': return 'Map Explorer & Analisis Spasial';
    case 'sls-master': return 'Master SLS & Wilayah Kota Palu';
    case 'audit-logs': return 'Audit Logs & Rekam Jejak Sistem';
    case 'documentation': return 'Dokumentasi Sistem & Panduan Operasional';
    case 'users': return 'Manajemen Pengguna & Hak Akses';
    case 'scraper-assistant': return 'Google Maps Scraper Assistant';
    case 'worker-monitor': return 'Live Worker Monitor & Remote Control';
    case 'leaderboard': return 'Leaderboard & Versus Arena';
    default: return 'Business Location Hub';
  }
});

const allNavItems: Array<{ label: string; to: string; icon: string; permission?: PermissionKey }> = [
  { label: 'Dashboard', to: '/', icon: 'dashboard' },
  { label: 'Data Usaha', to: '/businesses', icon: 'business', permission: 'businesses.view' },
  { label: 'Import Excel', to: '/imports', icon: 'upload_file', permission: 'imports.manage' },
  { label: 'Duplikat Usaha', to: '/duplicates', icon: 'content_copy', permission: 'duplicates.manage' },
  { label: 'Scraper Bridge', to: '/scraper-assistant', icon: 'travel_explore', permission: 'scraping.run' },
  { label: 'Worker Monitor', to: '/worker-monitor', icon: 'terminal', permission: 'scraping.run' },
  { label: 'Map Explorer', to: '/map-explorer', icon: 'map', permission: 'businesses.view' },
  { label: 'Master SLS', to: '/sls-master', icon: 'location_city', permission: 'sls.manage' },
  { label: 'Audit Logs', to: '/audit-logs', icon: 'rule', permission: 'audit.view' },
  { label: 'Leaderboard', to: '/leaderboard', icon: 'military_tech' },
  { label: 'Dokumentasi', to: '/documentation', icon: 'menu_book' },
  { label: 'Manajemen Pengguna', to: '/users', icon: 'manage_accounts', permission: 'users.manage' },
];

const navItems = computed(() => filterPermittedItems(allNavItems, authStore.permissions.value));

function isCurrentRoute(path: string): boolean {
  if (path === '/') {
    return route.path === '/';
  }
  return route.path.startsWith(path);
}

async function handleLogout() {
  const confirmed = await modal.confirm({
    title: 'Konfirmasi Keluar',
    message: 'Apakah Anda yakin ingin mengakhiri sesi dan keluar dari sistem verifikasi BPS Kota Palu?',
    type: 'danger',
    icon: 'logout',
    confirmText: 'Ya, Keluar',
    cancelText: 'Batal',
  });

  if (confirmed) {
    await authStore.logout();
    toast.info('Sesi Anda telah berhasil diakhiri.', 'Logout Berhasil');
    router.push('/login');
  }
}
</script>
