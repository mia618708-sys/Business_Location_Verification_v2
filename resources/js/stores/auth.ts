import { ref, computed, reactive } from 'vue';
import http from '../api/http';
import { canAccessPermission, type PermissionKey } from '../utils/permissions';

export interface User {
  id: number;
  name: string;
  email: string;
  role: string;
  role_label?: string;
  is_active?: boolean;
  permissions?: PermissionKey[];
  permission_overrides?: Partial<Record<PermissionKey, boolean>>;
}

function getInitialUser(): User | null {
  try {
    const raw = localStorage.getItem('auth_user');
    if (!raw) return null;
    const parsed = JSON.parse(raw);
    return parsed && parsed.name ? parsed : null;
  } catch {
    return null;
  }
}

// Module-level reactive singleton store
const state = reactive({
  user: getInitialUser(),
  token: localStorage.getItem('auth_token'),
  loading: false,
});

export function useAuthStore() {
  const user = computed(() => state.user);
  const token = computed(() => state.token);
  const loading = computed(() => state.loading);
  const isAuthenticated = computed(() => !!state.token);
  const permissions = computed<PermissionKey[]>(() => state.user?.permissions ?? []);

  async function fetchUser(): Promise<User | null> {
    const currentToken = state.token || localStorage.getItem('auth_token');
    if (!currentToken) {
      state.user = null;
      return null;
    }

    try {
      state.loading = true;
      const res = await http.get('/auth/me');
      if (res.data?.data?.user) {
        state.user = res.data.data.user;
        localStorage.setItem('auth_user', JSON.stringify(res.data.data.user));
        return state.user;
      }
    } catch (err: any) {
      if (err.response?.status === 401) {
        state.user = null;
        state.token = null;
        localStorage.removeItem('auth_token');
        localStorage.removeItem('auth_user');
      }
    } finally {
      state.loading = false;
    }
    return state.user;
  }

  async function ensureUserLoaded(): Promise<User | null> {
    if (state.user?.permissions) {
      return state.user;
    }

    return fetchUser();
  }

  function hasPermission(permission: PermissionKey): boolean {
    return canAccessPermission(permissions.value, permission);
  }

  async function login(email: string, password: string): Promise<User> {
    state.loading = true;
    try {
      const res = await http.post('/auth/login', { email, password });
      const data = res.data?.data;
      
      const authToken = data?.token || data?.spa_auth_token;
      if (authToken) {
        state.token = authToken;
        localStorage.setItem('auth_token', authToken);
      }
      
      if (data?.user) {
        state.user = data.user;
        localStorage.setItem('auth_user', JSON.stringify(data.user));
      }
      
      return data?.user;
    } finally {
      state.loading = false;
    }
  }

  async function logout(): Promise<void> {
    try {
      await http.post('/auth/logout');
    } catch (e) {
      // Ignore network errors on logout
    } finally {
      state.user = null;
      state.token = null;
      localStorage.removeItem('auth_token');
      localStorage.removeItem('auth_user');
    }
  }

  return {
    state,
    user,
    token,
    loading,
    isAuthenticated,
    permissions,
    fetchUser,
    ensureUserLoaded,
    hasPermission,
    login,
    logout,
  };
}
