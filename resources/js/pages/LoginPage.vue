<template>
  <div class="min-h-screen bg-main-background flex flex-col justify-between items-center p-4 sm:p-6 selection:bg-bps-blue-primary/15 selection:text-bps-blue-primary">
    <!-- Top Spacer for True Vertical Centering -->
    <div class="w-full h-2 sm:h-6 shrink-0"></div>

    <!-- Card Container -->
    <div class="w-full max-w-md bg-surface-white rounded-2xl shadow-md border border-border-default overflow-hidden my-auto">
      <div class="p-8">
        <!-- Header Section with Official Emblem -->
        <div class="text-center mb-8">
          <div class="flex justify-center mb-4">
            <img src="/images/palu_recovery_icon.svg" alt="Logo BPS Palu Recovery" class="w-16 h-16 object-contain drop-shadow-sm" />
          </div>
          <h1 class="font-headline text-headline-lg font-extrabold text-bps-blue-primary tracking-tight">Palu Business Recovery</h1>
          <p class="font-sans text-body-regular text-slate-secondary mt-1">Sistem Verifikasi Data Spasial Bisnis BPS Kota Palu</p>
        </div>

        <!-- Error Alert -->
        <div
          v-if="errorMessage"
          class="mb-6 p-4 rounded-xl bg-error-container/60 border border-error-container flex items-start gap-3 text-on-error-container font-sans text-body-regular animate-shake"
        >
          <span class="material-symbols-outlined text-error text-xl shrink-0 mt-0.5">error</span>
          <div class="text-xs">
            <span class="font-bold block mb-0.5">Gagal Masuk</span>
            {{ errorMessage }}
          </div>
        </div>

        <!-- Form Elements -->
        <form @submit.prevent="handleLogin" class="space-y-4">
          <div>
            <label class="block font-sans text-label-meta text-slate-secondary uppercase mb-1.5 font-bold" for="email">
              Email Pengguna
            </label>
            <div class="relative">
              <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-secondary text-lg">mail</span>
              <input
                id="email"
                v-model="email"
                type="email"
                required
                placeholder="nama@palu.local"
                class="w-full pl-10 pr-4 py-2.5 bg-ice-blue border border-border-default rounded-xl font-sans text-body-regular text-dark-navy placeholder:text-slate-secondary/60 focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all text-sm"
              />
            </div>
          </div>

          <div>
            <label class="block font-sans text-label-meta text-slate-secondary uppercase mb-1.5 font-bold" for="password">
              Password
            </label>
            <div class="relative">
              <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-secondary text-lg">lock</span>
              <input
                id="password"
                v-model="password"
                :type="showPassword ? 'text' : 'password'"
                required
                placeholder="••••••••"
                class="w-full pl-10 pr-11 py-2.5 bg-ice-blue border border-border-default rounded-xl font-sans text-body-regular text-dark-navy placeholder:text-slate-secondary/60 focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all text-sm"
              />
              <button
                type="button"
                @click="showPassword = !showPassword"
                class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-secondary hover:text-dark-navy"
              >
                <span class="material-symbols-outlined text-lg">{{ showPassword ? 'visibility_off' : 'visibility' }}</span>
              </button>
            </div>
          </div>

          <div class="flex items-center justify-between pt-1">
            <label class="flex items-center text-body-regular text-slate-secondary cursor-pointer">
              <input
                type="checkbox"
                v-model="rememberMe"
                class="h-4 w-4 text-primary focus:ring-primary/20 border-border-default rounded text-xs"
              />
              <span class="ml-2 text-xs">Ingat saya</span>
            </label>
          </div>

          <button
            type="submit"
            :disabled="loading"
            class="w-full flex justify-center items-center gap-2 py-3 px-4 rounded-xl font-headline text-body-semibold text-white bg-bps-blue-primary hover:bg-bps-blue-hover focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary transition-all shadow-sm disabled:opacity-50"
          >
            <span v-if="loading" class="material-symbols-outlined text-lg animate-spin">progress_activity</span>
            <span>{{ loading ? 'Memverifikasi...' : 'Masuk ke Sistem' }}</span>
          </button>
        </form>
      </div>
    </div>

    <!-- Sticky Bottom Footer Copyright -->
    <footer class="w-full py-4 text-center mt-auto shrink-0">
      <p class="font-sans text-label-meta text-slate-secondary">
        &copy; 2026 Badan Pusat Statistik Kota Palu. Hak cipta dilindungi undang-undang.
      </p>
    </footer>
  </div>
</template>

<script setup lang="ts">
import { ref } from 'vue';
import { useRouter } from 'vue-router';
import { useAuthStore } from '../stores/auth';
import { useToast } from '../composables/useToast';

const router = useRouter();
const authStore = useAuthStore();
const toast = useToast();

const email = ref('');
const password = ref('');
const rememberMe = ref(true);
const showPassword = ref(false);
const loading = ref(false);
const errorMessage = ref('');

async function handleLogin() {
  if (!email.value || !password.value) {
    errorMessage.value = 'Silakan isi email dan password.';
    return;
  }

  loading.value = true;
  errorMessage.value = '';
  try {
    const loggedUser = await authStore.login(email.value, password.value);
    toast.success(`Selamat datang, ${loggedUser.name}!`, 'Login Berhasil');
    router.push('/');
  } catch (err: any) {
    errorMessage.value = err.response?.data?.message || err.response?.data?.errors?.email?.[0] || 'Login gagal. Periksa email dan password Anda.';
    toast.error(errorMessage.value, 'Autentikasi Gagal');
  } finally {
    loading.value = false;
  }
}
</script>
