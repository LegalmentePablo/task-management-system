import { ref } from 'vue';

export function useApiErrors() {
  const errors = ref({});
  const generalError = ref('');

  function applyAxiosError(err) {
    errors.value = {};
    generalError.value = '';
    const payload = err?.response?.data?.errors;
    if (!payload) {
      generalError.value = err?.message ?? 'Unexpected error.';
      return;
    }

    if (payload.fields && typeof payload.fields === 'object') {
      errors.value = payload.fields;
    }
    if (payload.message) {
      generalError.value = payload.message;
    }
  }

  function clear() {
    errors.value = {};
    generalError.value = '';
  }

  function fieldErrors(field) {
    const list = errors.value?.[field];
    if (!list) return [];
    return Array.isArray(list) ? list : [String(list)];
  }

  return { errors, generalError, applyAxiosError, clear, fieldErrors };
}
