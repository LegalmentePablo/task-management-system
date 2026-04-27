import { http } from './http';

export function listTasks(params = {}) {
  return http.get('/tasks', { params }).then((r) => r.data);
}

export function fetchTask(id) {
  return http.get(`/tasks/${id}`).then((r) => r.data);
}

export function createTask(payload) {
  return http.post('/tasks', payload).then((r) => r.data);
}

export function updateTask(id, payload) {
  return http.put(`/tasks/${id}`, payload).then((r) => r.data);
}

export function changeTaskStatus(id, status) {
  return http.patch(`/tasks/${id}/status`, { status }).then((r) => r.data);
}

export function deleteTask(id) {
  return http.delete(`/tasks/${id}`).then((r) => r.data);
}
