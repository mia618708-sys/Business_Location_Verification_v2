<template>
  <div class="space-y-6">
    <section class="space-y-6">
      <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
          <p class="text-xs font-bold uppercase tracking-widest text-bps-blue-primary">Administrasi Akses</p>
          <h1 class="mt-1 font-headline text-2xl font-extrabold text-dark-navy">Manajemen Pengguna</h1>
          <p class="mt-1 text-sm text-slate-secondary">Kelola akun, role, izin khusus, dan kontrol password akses pengguna.</p>
        </div>
        <button class="inline-flex items-center justify-center gap-2 rounded-xl bg-bps-blue-primary px-4 py-2.5 text-sm font-bold text-white shadow-xs hover:bg-bps-blue-hover transition-colors" @click="openCreate">
          <span class="material-symbols-outlined text-lg">person_add</span> Tambah Pengguna
        </button>
      </div>

      <div class="grid gap-3 sm:grid-cols-3">
        <article class="rounded-2xl border border-border-default bg-white p-4 elevation-xs">
          <p class="text-xs font-bold uppercase text-slate-secondary">Aktif</p>
          <p class="mt-2 text-2xl font-extrabold text-bps-green-success">{{ summary.active ?? 0 }}</p>
        </article>
        <article class="rounded-2xl border border-border-default bg-white p-4 elevation-xs">
          <p class="text-xs font-bold uppercase text-slate-secondary">Nonaktif</p>
          <p class="mt-2 text-2xl font-extrabold text-secondary">{{ summary.inactive ?? 0 }}</p>
        </article>
        <article class="rounded-2xl border border-border-default bg-white p-4 elevation-xs">
          <p class="text-xs font-bold uppercase text-slate-secondary">Terhapus</p>
          <p class="mt-2 text-2xl font-extrabold text-error">{{ summary.deleted ?? 0 }}</p>
        </article>
      </div>

      <div class="rounded-2xl border border-border-default bg-white p-4 shadow-xs">
        <div class="grid gap-3 lg:grid-cols-[1fr_220px_220px]">
          <label class="relative">
            <span class="material-symbols-outlined absolute left-3 top-3 text-slate-secondary">search</span>
            <input v-model="filters.q" class="w-full rounded-xl border border-border-default bg-ice-blue py-2.5 pl-10 pr-3 text-sm focus:bg-white focus:outline-none focus:ring-2 focus:ring-bps-blue-primary/20" placeholder="Cari nama atau email" @input="scheduleLoad" />
          </label>
          <select v-model="filters.role" class="rounded-xl border border-border-default bg-ice-blue px-3 py-2.5 text-sm focus:bg-white focus:outline-none" @change="loadUsers">
            <option value="">Semua Role</option>
            <option v-for="role in roles" :key="role.value" :value="role.value">{{ role.label }}</option>
          </select>
          <select v-model="filters.status" class="rounded-xl border border-border-default bg-ice-blue px-3 py-2.5 text-sm focus:bg-white focus:outline-none" @change="loadUsers">
            <option value="">Semua Status</option>
            <option value="active">Aktif</option>
            <option value="inactive">Nonaktif</option>
          </select>
        </div>
        <div class="mt-4 flex gap-2 border-t border-border-default pt-4">
          <button v-for="tab in tabs" :key="tab.value" class="rounded-lg px-3 py-2 text-xs font-bold transition-colors" :class="deletedTab === tab.value ? 'bg-bps-blue-primary text-white' : 'bg-ice-blue text-slate-secondary hover:text-dark-navy'" @click="deletedTab = tab.value; page = 1; loadUsers()">
            {{ tab.label }}
          </button>
        </div>
      </div>

      <div class="overflow-hidden rounded-2xl border border-border-default bg-white shadow-xs">
        <div v-if="loading" class="p-10 text-center text-sm text-slate-secondary">Memuat akun…</div>
        <div v-else-if="users.length === 0" class="p-10 text-center text-sm text-slate-secondary">Tidak ada akun pada filter ini.</div>
        <div v-else class="overflow-x-auto">
          <table class="w-full min-w-[900px] text-left text-sm">
            <thead class="bg-ice-blue text-xs uppercase text-slate-secondary">
              <tr>
                <th class="px-5 py-3">Pengguna</th>
                <th class="px-5 py-3">Role</th>
                <th class="px-5 py-3">Status</th>
                <th class="px-5 py-3">Izin Efektif</th>
                <th class="px-5 py-3 text-right">Aksi</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-border-default">
              <tr v-for="user in users" :key="user.id" class="hover:bg-ice-blue/50 transition-colors">
                <td class="px-5 py-4">
                  <p class="font-bold text-dark-navy">{{ user.name }}</p>
                  <p class="text-xs text-slate-secondary">{{ user.email }}</p>
                </td>
                <td class="px-5 py-4">
                  <span class="rounded-full bg-soft-blue px-2.5 py-1 text-xs font-bold text-bps-blue-primary">{{ user.role_label }}</span>
                </td>
                <td class="px-5 py-4">
                  <span class="rounded-full px-2.5 py-1 text-xs font-bold" :class="user.deleted_at ? 'bg-error-container text-error' : user.is_active ? 'bg-soft-green text-bps-green-success' : 'bg-soft-orange text-secondary'">
                    {{ user.deleted_at ? 'Terhapus' : user.is_active ? 'Aktif' : 'Nonaktif' }}
                  </span>
                </td>
                <td class="px-5 py-4 text-xs text-slate-secondary">{{ user.permissions.length }} izin</td>
                <td class="px-5 py-4">
                  <div class="flex justify-end gap-1.5">
                    <template v-if="user.deleted_at">
                      <button class="action-button text-bps-green-success" @click="restoreUser(user)">Pulihkan</button>
                    </template>
                    <template v-else>
                      <button class="action-button text-bps-blue-primary" @click="openEdit(user)">Edit</button>
                      <button class="action-button text-secondary" @click="openResetPassword(user)">Reset Password</button>
                      <button v-if="user.id !== currentUserId" class="action-button" :class="user.is_active ? 'text-secondary' : 'text-bps-green-success'" @click="toggleActive(user)">
                        {{ user.is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                      </button>
                      <button v-if="user.id !== currentUserId" class="action-button text-error" @click="deleteUser(user)">Hapus Akun</button>
                    </template>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
        <div class="flex items-center justify-between border-t border-border-default px-5 py-3 text-xs text-slate-secondary">
          <span>Total {{ total }} akun</span>
          <div class="flex gap-2">
            <button class="rounded-lg border px-3 py-1.5 disabled:opacity-40 hover:bg-ice-blue transition-colors" :disabled="page <= 1" @click="page--; loadUsers()">Sebelumnya</button>
            <span class="px-2 py-1.5 font-bold text-dark-navy">{{ page }} / {{ lastPage }}</span>
            <button class="rounded-lg border px-3 py-1.5 disabled:opacity-40 hover:bg-ice-blue transition-colors" :disabled="page >= lastPage" @click="page++; loadUsers()">Berikutnya</button>
          </div>
        </div>
      </div>
    </section>

    <!-- Modal Form Tambah / Edit Pengguna -->
    <div v-if="formOpen" class="fixed inset-0 z-[70] flex items-center justify-center bg-dark-navy/45 p-4 backdrop-blur-xs" @click.self="closeForm">
      <form class="max-h-[92vh] w-full max-w-2xl overflow-y-auto rounded-2xl bg-white p-6 shadow-2xl" @submit.prevent="saveUser">
        <div class="flex items-start justify-between">
          <div>
            <h2 class="text-xl font-extrabold text-dark-navy">{{ editingUser ? 'Edit Pengguna' : 'Tambah Pengguna Baru' }}</h2>
            <p class="text-sm text-slate-secondary">Tetapkan identitas, role, password, dan izin yang diperlukan.</p>
          </div>
          <button type="button" class="material-symbols-outlined text-slate-secondary hover:text-dark-navy" @click="closeForm">close</button>
        </div>

        <div class="mt-5 grid gap-4 sm:grid-cols-2">
          <label class="field-label sm:col-span-2">
            Nama Lengkap
            <input v-model="form.name" required class="field-input" placeholder="Misal: Budi Santoso" />
          </label>
          <label class="field-label">
            Email Login
            <input v-model="form.email" required type="email" class="field-input" placeholder="budi@bps.go.id" />
          </label>
          <label class="field-label">
            Role
            <select v-model="form.role" class="field-input" @change="form.permission_overrides = {}">
              <option v-for="role in roles" :key="role.value" :value="role.value">{{ role.label }}</option>
            </select>
          </label>

          <!-- Password Options on Create -->
          <template v-if="!editingUser">
            <div class="sm:col-span-2 rounded-xl border border-border-default bg-ice-blue/60 p-4 space-y-3">
              <div class="flex items-start justify-between gap-2">
                <div>
                  <span class="text-xs font-bold text-dark-navy block">Kredensial Password Akses</span>
                  <span class="text-[11px] text-slate-secondary">Masukkan password kustom atau kosongkan agar sistem membuatkan password acak yang kuat secara otomatis.</span>
                </div>
                <span class="text-[10px] font-bold uppercase tracking-wider text-bps-blue-primary bg-soft-blue px-2 py-0.5 rounded">Opsional</span>
              </div>
              <div class="grid gap-3 sm:grid-cols-2">
                <label class="field-label">
                  Password Kustom
                  <input v-model="form.password" type="password" minlength="8" class="field-input bg-white" placeholder="Kosongkan untuk random" />
                </label>
                <label class="field-label">
                  Konfirmasi Password
                  <input v-model="form.password_confirmation" type="password" minlength="8" class="field-input bg-white" placeholder="Ulangi password kustom" />
                </label>
              </div>
            </div>
          </template>

          <label v-if="editingUser" class="field-label sm:col-span-2">
            <span class="flex items-center gap-2 text-dark-navy font-bold">
              <input v-model="form.is_active" type="checkbox" class="rounded text-bps-blue-primary focus:ring-bps-blue-primary" /> Akun aktif
            </span>
          </label>
        </div>

        <div class="mt-5 rounded-xl border border-border-default bg-ice-blue p-4">
          <h3 class="text-sm font-bold text-dark-navy">Penyesuaian Izin</h3>
          <p class="mb-3 text-xs text-slate-secondary">Kosong berarti memakai preset role. Izin Manajemen Pengguna selalu terkunci untuk Administrator.</p>
          <div class="grid gap-2 sm:grid-cols-2">
            <label v-for="permission in editablePermissions" :key="permission.key" class="flex items-center gap-2 rounded-lg bg-white px-3 py-2 text-xs hover:bg-soft-blue/40 transition-colors cursor-pointer">
              <input type="checkbox" :checked="isPermissionEnabled(permission.key)" class="rounded text-bps-blue-primary focus:ring-bps-blue-primary" @change="setPermissionOverride(permission.key, ($event.target as HTMLInputElement).checked)" />
              <span class="text-slate-body">{{ permission.label }}</span>
            </label>
          </div>
        </div>

        <p v-if="formError" class="mt-4 rounded-lg bg-error-container p-3 text-sm text-error font-medium">{{ formError }}</p>
        
        <div class="mt-6 flex justify-end gap-2">
          <button type="button" class="rounded-xl border border-border-default px-4 py-2 text-sm font-bold text-slate-secondary hover:bg-ice-blue transition-colors" @click="closeForm">Batal</button>
          <button :disabled="saving" class="rounded-xl bg-bps-blue-primary px-5 py-2 text-sm font-bold text-white hover:bg-bps-blue-hover disabled:opacity-50 transition-colors shadow-xs">
            {{ saving ? 'Menyimpan…' : 'Simpan Akun' }}
          </button>
        </div>
      </form>
    </div>

    <!-- Modal Reset Password -->
    <div v-if="resetModalOpen" class="fixed inset-0 z-[75] flex items-center justify-center bg-dark-navy/45 p-4 backdrop-blur-xs" @click.self="closeResetModal">
      <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl">
        <div class="flex items-start justify-between">
          <div>
            <h2 class="text-xl font-extrabold text-dark-navy">Reset Password</h2>
            <p class="text-xs text-slate-secondary mt-0.5">Pengguna: <strong class="text-dark-navy">{{ resetTargetUser?.name }}</strong> ({{ resetTargetUser?.email }})</p>
          </div>
          <button type="button" class="material-symbols-outlined text-slate-secondary hover:text-dark-navy" @click="closeResetModal">close</button>
        </div>

        <form class="mt-5 space-y-4" @submit.prevent="executeResetPassword">
          <div class="rounded-xl border border-border-default bg-ice-blue/60 p-3.5 space-y-3">
            <p class="text-xs text-slate-secondary">
              💡 Masukkan password kustom baru, atau <strong>kosongkan</strong> agar sistem membuatkan password acak otomatis yang aman.
            </p>
            <div>
              <label class="field-label">Password Baru (Opsional)
                <input v-model="resetForm.password" type="password" minlength="8" class="field-input bg-white" placeholder="Biarkan kosong untuk random" />
              </label>
            </div>
            <div>
              <label class="field-label">Konfirmasi Password Baru
                <input v-model="resetForm.password_confirmation" type="password" minlength="8" class="field-input bg-white" placeholder="Ulangi password baru" />
              </label>
            </div>
          </div>

          <p v-if="resetError" class="rounded-lg bg-error-container p-3 text-xs text-error font-medium">{{ resetError }}</p>

          <div class="flex justify-end gap-2 pt-2">
            <button type="button" class="rounded-xl border border-border-default px-4 py-2 text-sm font-bold text-slate-secondary hover:bg-ice-blue transition-colors" @click="closeResetModal">Batal</button>
            <button :disabled="resetting" class="rounded-xl bg-secondary px-5 py-2 text-sm font-bold text-white hover:opacity-90 disabled:opacity-50 transition-all shadow-xs">
              {{ resetting ? 'Memproses…' : 'Tetapkan Password' }}
            </button>
          </div>
        </form>
      </div>
    </div>

    <!-- Modal Dialog Password Sekali Tampil (Untuk Password Acak) -->
    <div v-if="oneTimePassword" class="fixed inset-0 z-[80] flex items-center justify-center bg-dark-navy/55 p-4 backdrop-blur-xs" @click.self="closePasswordDialog">
      <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl">
        <div class="flex items-center gap-3 text-bps-green-success mb-2">
          <span class="material-symbols-outlined text-2xl">check_circle</span>
          <h2 class="text-xl font-extrabold text-dark-navy">Password Berhasil Dibuat</h2>
        </div>
        <p class="text-sm text-slate-secondary">Salin dan berikan password ini langsung kepada pengguna. Password tidak dapat dilihat lagi setelah dialog ditutup.</p>
        
        <div class="mt-4 flex items-center justify-between gap-3 rounded-xl bg-dark-navy p-3.5 shadow-inner">
          <code class="min-w-0 flex-1 break-all font-mono text-sm font-bold text-emerald-400 select-all">{{ oneTimePassword }}</code>
          <button class="inline-flex items-center gap-1 rounded-lg bg-white/15 px-3 py-2 text-xs font-bold text-white hover:bg-white/25 transition-colors" @click="copyPassword">
            <span class="material-symbols-outlined text-sm">content_copy</span> Salin
          </button>
        </div>

        <button class="mt-5 w-full rounded-xl bg-bps-blue-primary py-2.5 text-sm font-bold text-white hover:bg-bps-blue-hover transition-colors shadow-xs" @click="closePasswordDialog">
          Sudah Disimpan, Tutup
        </button>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue';
import http from '../api/http';
import { useAuthStore } from '../stores/auth';
import { useModal } from '../composables/useModal';
import { useToast } from '../composables/useToast';
import type { PermissionKey } from '../utils/permissions';

interface ManagedUser { 
  id: number; 
  name: string; 
  email: string; 
  role: string; 
  role_label: string; 
  is_active: boolean; 
  deleted_at: string | null; 
  permissions: string[]; 
  permission_preset: Record<string, boolean>; 
  permission_overrides: Record<string, boolean>; 
}

const roles = [
  { value: 'admin', label: 'Administrator' }, 
  { value: 'supervisor', label: 'Supervisor / Reviewer' }, 
  { value: 'operator', label: 'Operator Data' }, 
  { value: 'field_officer', label: 'Petugas Lapangan' }
];

const editablePermissions: Array<{ key: PermissionKey; label: string }> = [
  { key: 'businesses.view', label: 'Lihat Data Usaha' }, 
  { key: 'businesses.update', label: 'Ubah Data Usaha' }, 
  { key: 'businesses.delete', label: 'Hapus Data Usaha' }, 
  { key: 'imports.manage', label: 'Kelola Import' }, 
  { key: 'scraping.run', label: 'Jalankan Scraping' }, 
  { key: 'verification.submit', label: 'Validasi Lapangan' }, 
  { key: 'duplicates.manage', label: 'Kelola Duplikat' }, 
  { key: 'sls.manage', label: 'Kelola Master SLS' }, 
  { key: 'audit.view', label: 'Lihat Audit Log' }
];

const tabs = [
  { value: 'active', label: 'Akun Aktif & Nonaktif' }, 
  { value: 'deleted', label: 'Akun Terhapus' }
];

const auth = useAuthStore(); 
const modal = useModal(); 
const toast = useToast();

const currentUserId = computed(() => auth.user.value?.id); 
const users = ref<ManagedUser[]>([]); 
const loading = ref(false); 
const saving = ref(false); 
const page = ref(1); 
const lastPage = ref(1); 
const total = ref(0); 
const summary = ref<Record<string, number>>({}); 
const deletedTab = ref('active'); 
const filters = reactive({ q: '', role: '', status: '' }); 
let debounceTimer: ReturnType<typeof setTimeout>;

const formOpen = ref(false); 
const editingUser = ref<ManagedUser | null>(null); 
const formError = ref(''); 
const oneTimePassword = ref<string | null>(null);

const form = reactive({ 
  name: '', 
  email: '', 
  role: 'operator', 
  is_active: true, 
  password: '', 
  password_confirmation: '', 
  permission_overrides: {} as Record<string, boolean> 
});

// Reset Password Modal State
const resetModalOpen = ref(false);
const resetTargetUser = ref<ManagedUser | null>(null);
const resetting = ref(false);
const resetError = ref('');
const resetForm = reactive({
  password: '',
  password_confirmation: '',
});

function scheduleLoad() { 
  clearTimeout(debounceTimer); 
  debounceTimer = setTimeout(() => { page.value = 1; loadUsers(); }, 300); 
}

async function loadUsers() { 
  loading.value = true; 
  try { 
    const { data } = await http.get('/users', { 
      params: { 
        ...filters, 
        page: page.value, 
        deleted: deletedTab.value === 'deleted' ? 'only' : undefined 
      } 
    }); 
    users.value = data.data; 
    lastPage.value = data.meta.last_page; 
    total.value = data.meta.total; 
    summary.value = data.meta.summary; 
  } finally { 
    loading.value = false; 
  } 
}

function openCreate() { 
  editingUser.value = null; 
  Object.assign(form, { 
    name: '', 
    email: '', 
    role: 'operator', 
    is_active: true, 
    password: '', 
    password_confirmation: '', 
    permission_overrides: {} 
  }); 
  formError.value = ''; 
  formOpen.value = true; 
}

function openEdit(user: ManagedUser) { 
  editingUser.value = user; 
  Object.assign(form, { 
    name: user.name, 
    email: user.email, 
    role: user.role, 
    is_active: user.is_active, 
    password: '', 
    password_confirmation: '', 
    permission_overrides: { ...user.permission_overrides } 
  }); 
  formError.value = ''; 
  formOpen.value = true; 
}

function closeForm() { 
  formOpen.value = false; 
  formError.value = ''; 
}

function presetForRole(key: string): boolean { 
  const presets: Record<string, string[]> = { 
    admin: editablePermissions.map((p) => p.key), 
    supervisor: ['businesses.view', 'businesses.update', 'verification.submit', 'duplicates.manage', 'audit.view'], 
    operator: ['businesses.view', 'businesses.update', 'imports.manage', 'scraping.run'], 
    field_officer: ['businesses.view', 'verification.submit'] 
  }; 
  return presets[form.role]?.includes(key) ?? false; 
}

function isPermissionEnabled(key: PermissionKey): boolean { 
  return key in form.permission_overrides ? form.permission_overrides[key] : presetForRole(key); 
}

function setPermissionOverride(key: PermissionKey, enabled: boolean) { 
  if (enabled === presetForRole(key)) delete form.permission_overrides[key]; 
  else form.permission_overrides[key] = enabled; 
}

async function saveUser() { 
  saving.value = true; 
  formError.value = ''; 
  try { 
    const payload: any = { 
      name: form.name, 
      email: form.email, 
      role: form.role, 
      permission_overrides: form.permission_overrides 
    }; 
    
    let response; 
    if (editingUser.value) { 
      payload.is_active = form.is_active; 
      response = await http.put(`/users/${editingUser.value.id}`, payload); 
    } else { 
      if (form.password && form.password.trim()) { 
        payload.password = form.password; 
        payload.password_confirmation = form.password_confirmation; 
        payload.generate_password = false;
      } else {
        payload.generate_password = true;
      }
      response = await http.post('/users', payload); 
    } 

    const generated = response.data?.data?.generated_password; 
    closeForm(); 
    if (generated) {
      oneTimePassword.value = generated; 
    } else if (!editingUser.value) {
      toast.success('Pengguna baru berhasil dibuat dengan password kustom.');
    } else {
      toast.success('Data akun berhasil diperbarui.');
    }
    await loadUsers(); 
  } catch (error: any) { 
    formError.value = error.response?.data?.message || 'Akun gagal disimpan.'; 
  } finally { 
    saving.value = false; 
  } 
}

function openResetPassword(user: ManagedUser) {
  resetTargetUser.value = user;
  resetForm.password = '';
  resetForm.password_confirmation = '';
  resetError.value = '';
  resetModalOpen.value = true;
}

function closeResetModal() {
  resetModalOpen.value = false;
  resetTargetUser.value = null;
  resetError.value = '';
}

async function executeResetPassword() {
  if (!resetTargetUser.value) return;
  resetting.value = true;
  resetError.value = '';

  try {
    const payload: any = {};
    if (resetForm.password && resetForm.password.trim()) {
      payload.password = resetForm.password;
      payload.password_confirmation = resetForm.password_confirmation;
      payload.generate_password = false;
    } else {
      payload.generate_password = true;
    }

    const { data } = await http.post(`/users/${resetTargetUser.value.id}/reset-password`, payload);
    const generated = data.data?.generated_password;
    closeResetModal();

    if (generated) {
      oneTimePassword.value = generated;
    } else {
      toast.success(`Password baru untuk ${resetTargetUser.value.name} berhasil diterapkan.`);
    }

    await loadUsers();
  } catch (error: any) {
    resetError.value = error.response?.data?.message || 'Gagal mereset password.';
  } finally {
    resetting.value = false;
  }
}

async function toggleActive(user: ManagedUser) { 
  const action = user.is_active ? 'deactivate' : 'activate'; 
  if (!await modal.confirm({ 
    title: user.is_active ? 'Nonaktifkan Akun' : 'Aktifkan Akun', 
    message: `${user.name} (${user.email}) akan ${user.is_active ? 'kehilangan akses' : 'mendapat akses kembali'}.`, 
    type: 'warning', 
    confirmText: user.is_active ? 'Nonaktifkan' : 'Aktifkan', 
    cancelText: 'Batal' 
  })) return; 
  
  try { 
    await http.post(`/users/${user.id}/${action}`); 
    await loadUsers(); 
  } catch (error: any) { 
    toast.error(error.response?.data?.message || 'Status akun gagal diubah.'); 
  } 
}

async function deleteUser(user: ManagedUser) { 
  if (!await modal.confirm({ 
    title: 'Hapus Akun', 
    message: `Hapus akun ${user.name} (${user.email})? Riwayat audit tetap dipertahankan.`, 
    type: 'danger', 
    confirmText: 'Hapus Akun', 
    cancelText: 'Batal' 
  })) return; 
  
  try { 
    await http.delete(`/users/${user.id}`); 
    await loadUsers(); 
  } catch (error: any) { 
    toast.error(error.response?.data?.message || 'Akun gagal dihapus.'); 
  } 
}

async function restoreUser(user: ManagedUser) { 
  await http.post(`/users/${user.id}/restore`); 
  toast.success('Akun dipulihkan dalam keadaan nonaktif.'); 
  await loadUsers(); 
}

async function copyPassword() { 
  if (oneTimePassword.value) { 
    await navigator.clipboard.writeText(oneTimePassword.value); 
    toast.success('Password berhasil disalin ke clipboard.'); 
  } 
}

function closePasswordDialog() { 
  oneTimePassword.value = null; 
}

onMounted(loadUsers);
</script>

<style scoped>
.action-button { @apply rounded-lg px-2.5 py-1.5 text-xs font-bold hover:bg-ice-blue transition-colors; }
.field-label { @apply text-xs font-bold uppercase tracking-wide text-slate-secondary; }
.field-input { @apply mt-1.5 w-full rounded-xl border border-border-default bg-ice-blue px-3 py-2.5 text-sm font-normal normal-case tracking-normal text-dark-navy focus:bg-white focus:outline-none focus:ring-2 focus:ring-bps-blue-primary/20 transition-all; }
</style>
