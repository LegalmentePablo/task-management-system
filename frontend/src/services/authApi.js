import { http } from './http';

export function login(credentials) {
  return http.post('/auth/login', credentials).then((r) => r.data);
}

export function register(payload) {
  return http.post('/auth/register', payload).then((r) => r.data);
}

export function refreshSession(refreshToken) {
  return http.post('/auth/refresh', { refreshToken }).then((r) => r.data);
}

export function logout(refreshToken) {
  return http.post('/auth/logout', { refreshToken }).then((r) => r.data);
}

export function fetchMe() {
  return http.get('/auth/me').then((r) => r.data);
}

export function forgotPassword(email) {
  return http.post('/auth/forgot-password', { email }).then((r) => r.data);
}

export function resetPassword(token, password) {
  return http.post('/auth/reset-password', { token, password }).then((r) => r.data);
}

export function fetchCsrfToken() {
  return http.get('/csrf-token').then((r) => r.data);
}
