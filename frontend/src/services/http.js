import axios from 'axios';
import { useAuthStore } from '@/stores/auth';

const baseURL = import.meta.env.VITE_API_BASE_URL ?? 'http://127.0.0.1:8000/api';
const UNSAFE_METHODS = ['post', 'put', 'patch', 'delete'];
const CSRF_EXEMPT_PATHS = [
  '/auth/login',
  '/auth/register',
  '/auth/refresh',
  '/auth/logout',
  '/auth/forgot-password',
  '/auth/reset-password',
];

export const http = axios.create({
  baseURL,
  headers: { 'Content-Type': 'application/json' },
  timeout: 15000,
});

let refreshPromise = null;

http.interceptors.request.use((config) => {
  const auth = useAuthStore();
  if (auth.accessToken) {
    config.headers = config.headers ?? {};
    config.headers.Authorization = `Bearer ${auth.accessToken}`;
  }

  const method = (config.method ?? 'get').toLowerCase();
  const url = config.url ?? '';
  const exempt = CSRF_EXEMPT_PATHS.some((p) => url === p || url.startsWith(p + '?'));
  if (auth.csrfToken && UNSAFE_METHODS.includes(method) && !exempt) {
    config.headers = config.headers ?? {};
    config.headers['X-CSRF-Token'] = auth.csrfToken;
  }

  return config;
});

http.interceptors.response.use(
  (response) => response,
  async (error) => {
    const auth = useAuthStore();
    const original = error.config;
    const status = error.response?.status;

    if (status !== 401 || original?._retried || original?.url?.includes('/auth/refresh')) {
      return Promise.reject(error);
    }

    original._retried = true;

    refreshPromise = refreshPromise ?? auth.refresh();

    try {
      await refreshPromise;
    } catch (refreshError) {
      auth.clearSession();
      throw refreshError;
    } finally {
      refreshPromise = null;
    }

    original.headers.Authorization = `Bearer ${auth.accessToken}`;
    return http(original);
  },
);
