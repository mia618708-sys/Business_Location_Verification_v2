import { createRouter, createWebHistory, type RouteRecordRaw } from 'vue-router';
import { useAuthStore } from '../stores/auth';
import type { PermissionKey } from '../utils/permissions';

declare module 'vue-router' {
  interface RouteMeta {
    requiresAuth?: boolean;
    guestOnly?: boolean;
    permission?: PermissionKey;
  }
}

const routes: RouteRecordRaw[] = [
  {
    path: '/',
    name: 'dashboard',
    component: () => import('@/pages/DashboardPage.vue'),
    meta: { requiresAuth: true },
  },
  {
    path: '/login',
    name: 'login',
    component: () => import('@/pages/LoginPage.vue'),
    meta: { guestOnly: true },
  },
  {
    path: '/businesses',
    name: 'businesses',
    component: () => import('@/pages/BusinessesPage.vue'),
    meta: { requiresAuth: true, permission: 'businesses.view' },
  },
  {
    path: '/businesses/:id',
    name: 'business-detail',
    component: () => import('@/pages/BusinessDetailPage.vue'),
    meta: { requiresAuth: true, permission: 'businesses.view' },
  },
  {
    path: '/imports',
    name: 'imports',
    component: () => import('@/pages/ImportsPage.vue'),
    meta: { requiresAuth: true, permission: 'imports.manage' },
  },
  {
    path: '/duplicates',
    name: 'duplicates',
    component: () => import('@/pages/DuplicatesPage.vue'),
    meta: { requiresAuth: true, permission: 'duplicates.manage' },
  },
  {
    path: '/map',
    alias: '/map-explorer',
    name: 'map-explorer',
    component: () => import('@/pages/MapExplorerPage.vue'),
    meta: { requiresAuth: true, permission: 'businesses.view' },
  },
  {
    path: '/sls',
    alias: '/sls-master',
    name: 'sls-master',
    component: () => import('@/pages/SlsMasterPage.vue'),
    meta: { requiresAuth: true, permission: 'sls.manage' },
  },
  {
    path: '/audit-logs',
    name: 'audit-logs',
    component: () => import('@/pages/AuditLogsPage.vue'),
    meta: { requiresAuth: true, permission: 'audit.view' },
  },
  {
    path: '/documentation',
    name: 'documentation',
    component: () => import('@/pages/DocumentationPage.vue'),
    meta: { requiresAuth: true },
  },
  {
    path: '/users',
    name: 'users',
    component: () => import('@/pages/UsersPage.vue'),
    meta: { requiresAuth: true, permission: 'users.manage' },
  },
  {
    path: '/scraper-assistant',
    name: 'scraper-assistant',
    component: () => import('@/pages/ScraperAssistantPage.vue'),
    meta: { requiresAuth: true, permission: 'scraping.run' },
  },
  {
    path: '/worker-monitor',
    name: 'worker-monitor',
    component: () => import('@/pages/WorkerMonitorPage.vue'),
    meta: { requiresAuth: true, permission: 'scraping.run' },
  },
  {
    path: '/leaderboard',
    name: 'leaderboard',
    component: () => import('@/pages/LeaderboardPage.vue'),
    meta: { requiresAuth: true },
  },
  {
    path: '/verification-queue',
    name: 'verification-queue',
    component: () => import('@/pages/VerificationQueuePage.vue'),
    meta: { requiresAuth: true, permission: 'verification.submit' },
  },
  {
    path: '/:pathMatch(.*)*',
    redirect: '/',
  },
];

const router = createRouter({
  history: createWebHistory(),
  routes,
});

router.beforeEach(async (to) => {
  const token = localStorage.getItem('auth_token');

  if (to.meta.requiresAuth && !token) {
    return '/login';
  }

  if (to.meta.requiresAuth && to.meta.permission) {
    const authStore = useAuthStore();
    await authStore.ensureUserLoaded();

    if (!authStore.hasPermission(to.meta.permission)) {
      return '/';
    }
  }

  return true;
});

export default router;
