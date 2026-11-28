import { ref } from 'vue';

export interface ToastItem {
  id: number;
  type: 'success' | 'error' | 'info' | 'warning';
  title?: string;
  message: string;
  duration?: number;
}

const toasts = ref<ToastItem[]>([]);
let toastIdCounter = 0;

export function useToast() {
  function show(message: string, type: ToastItem['type'] = 'info', title?: string, duration = 3500) {
    const id = ++toastIdCounter;
    const item: ToastItem = { id, type, title, message, duration };
    toasts.value.push(item);

    if (duration > 0) {
      setTimeout(() => {
        remove(id);
      }, duration);
    }
  }

  function success(message: string, title = 'Berhasil') {
    show(message, 'success', title);
  }

  function error(message: string, title = 'Terjadi Kesalahan') {
    show(message, 'error', title, 4500);
  }

  function info(message: string, title = 'Informasi') {
    show(message, 'info', title);
  }

  function warning(message: string, title = 'Peringatan') {
    show(message, 'warning', title);
  }

  function remove(id: number) {
    toasts.value = toasts.value.filter(t => t.id !== id);
  }

  return {
    toasts,
    show,
    success,
    error,
    info,
    warning,
    remove,
  };
}
