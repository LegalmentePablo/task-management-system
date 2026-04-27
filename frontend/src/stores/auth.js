import { defineStore } from 'pinia';
import {
  fetchCsrfToken,
  fetchMe,
  login as loginApi,
  logout as logoutApi,
  refreshSession,
} from '@/services/authApi';

const STORAGE_KEY = 'tms.session';

function readSession() {
  try {
    const raw = localStorage.getItem(STORAGE_KEY);
    return raw ? JSON.parse(raw) : null;
  } catch {
    return null;
  }
}

export const useAuthStore = defineStore('auth', {
  state: () => ({
    accessToken: null,
    refreshToken: null,
    csrfToken: null,
    currentUser: null,
    bootstrapped: false,
  }),
  getters: {
    isAuthenticated: (state) => Boolean(state.accessToken && state.currentUser),
  },
  actions: {
    persist() {
      localStorage.setItem(
        STORAGE_KEY,
        JSON.stringify({ accessToken: this.accessToken, refreshToken: this.refreshToken }),
      );
    },
    clearSession() {
      this.accessToken = null;
      this.refreshToken = null;
      this.csrfToken = null;
      this.currentUser = null;
      localStorage.removeItem(STORAGE_KEY);
    },
    async loadCsrf() {
      try {
        const response = await fetchCsrfToken();
        this.csrfToken = response.data.csrf_token;
      } catch {
        this.csrfToken = null;
      }
    },
    async bootstrap() {
      const stored = readSession();
      if (!stored?.accessToken) {
        this.bootstrapped = true;
        return;
      }
      this.accessToken = stored.accessToken;
      this.refreshToken = stored.refreshToken;

      try {
        const me = await fetchMe();
        this.currentUser = me.data;
        await this.loadCsrf();
      } catch {
        this.clearSession();
      } finally {
        this.bootstrapped = true;
      }
    },
    async login(credentials) {
      const response = await loginApi(credentials);
      const payload = response.data;
      this.accessToken = payload.token;
      this.refreshToken = payload.refresh_token;
      this.currentUser = payload.user;
      this.persist();
      await this.loadCsrf();
    },
    async refresh() {
      if (!this.refreshToken) {
        throw new Error('No refresh token available.');
      }

      const response = await refreshSession(this.refreshToken);
      const payload = response.data;
      this.accessToken = payload.token;
      this.refreshToken = payload.refresh_token;
      this.persist();

      if (!this.currentUser) {
        const me = await fetchMe();
        this.currentUser = me.data;
      }
      await this.loadCsrf();
    },
    async logout() {
      const token = this.refreshToken;
      this.clearSession();
      if (token) {
        try { await logoutApi(token); } catch { /* server-side logout is best-effort */ }
      }
    },
  },
});
