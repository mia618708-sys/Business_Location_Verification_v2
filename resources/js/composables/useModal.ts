import { ref } from 'vue';

export interface ModalOptions {
  title: string;
  message: string;
  type?: 'primary' | 'danger' | 'warning' | 'success';
  icon?: string;
  confirmText?: string;
  cancelText?: string;
  showCancel?: boolean;
}

interface ModalState extends ModalOptions {
  isOpen: boolean;
  resolve?: (value: boolean) => void;
}

const modalState = ref<ModalState>({
  isOpen: false,
  title: '',
  message: '',
  type: 'primary',
  icon: 'info',
  confirmText: 'Konfirmasi',
  cancelText: 'Batal',
  showCancel: true,
});

export function useModal() {
  function confirm(options: ModalOptions): Promise<boolean> {
    return new Promise((resolve) => {
      modalState.value = {
        ...options,
        type: options.type || 'primary',
        icon: options.icon || (options.type === 'danger' ? 'warning' : options.type === 'success' ? 'check_circle' : 'help_outline'),
        confirmText: options.confirmText || 'Ya, Lanjutkan',
        cancelText: options.cancelText || 'Batal',
        showCancel: options.showCancel !== false,
        isOpen: true,
        resolve,
      };
    });
  }

  function alert(message: string, title = 'Pemberitahuan', type: ModalOptions['type'] = 'primary'): Promise<boolean> {
    return confirm({
      title,
      message,
      type,
      confirmText: 'Mengerti',
      showCancel: false,
    });
  }

  function handleConfirm() {
    if (modalState.value.resolve) {
      modalState.value.resolve(true);
    }
    modalState.value.isOpen = false;
  }

  function handleCancel() {
    if (modalState.value.resolve) {
      modalState.value.resolve(false);
    }
    modalState.value.isOpen = false;
  }

  return {
    modalState,
    confirm,
    alert,
    handleConfirm,
    handleCancel,
  };
}
