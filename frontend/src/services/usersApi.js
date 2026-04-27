import { http } from './http';

export function listUsers() {
  return http.get('/users').then((r) => r.data);
}

export function updateUserRoles(id, roles) {
  return http.patch(`/users/${id}/role`, { roles }).then((r) => r.data);
}
