import { http } from './http';

export function listCategories() {
  return http.get('/categories').then((r) => r.data);
}

export function createCategory(payload) {
  return http.post('/categories', payload).then((r) => r.data);
}

export function updateCategory(id, payload) {
  return http.put(`/categories/${id}`, payload).then((r) => r.data);
}

export function deleteCategory(id) {
  return http.delete(`/categories/${id}`).then((r) => r.data);
}
