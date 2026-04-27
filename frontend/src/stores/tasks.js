import { defineStore } from 'pinia';
import { listTasks, createTask, updateTask, deleteTask, changeTaskStatus, fetchTask } from '@/services/tasksApi';

export const useTasksStore = defineStore('tasks', {
  state: () => ({
    items: [],
    total: 0,
    loading: false,
    error: null,
    filters: {
      status: '',
      priority: '',
      search: '',
      sort: 'createdAt',
      order: 'desc',
      page: 1,
      limit: 20,
    },
  }),
  actions: {
    async load() {
      this.loading = true;
      this.error = null;
      try {
        const cleaned = Object.fromEntries(Object.entries(this.filters).filter(([, v]) => v !== '' && v !== null));
        const response = await listTasks(cleaned);
        this.items = response.data;
        this.total = response.meta?.total ?? response.data.length;
      } catch (err) {
        this.error = err.response?.data?.errors?.message ?? 'Unable to load tasks.';
      } finally {
        this.loading = false;
      }
    },
    async fetchOne(id) {
      const response = await fetchTask(id);
      return response.data;
    },
    async create(payload) {
      const response = await createTask(payload);
      this.items = [response.data, ...this.items];
      return response.data;
    },
    async update(id, payload) {
      const response = await updateTask(id, payload);
      this.items = this.items.map((task) => (task.id === id ? response.data : task));
      return response.data;
    },
    async setStatus(id, status) {
      const response = await changeTaskStatus(id, status);
      this.items = this.items.map((task) => (task.id === id ? response.data : task));
    },
    async remove(id) {
      await deleteTask(id);
      this.items = this.items.filter((task) => task.id !== id);
    },
    setFilter(name, value) {
      this.filters = { ...this.filters, [name]: value, page: 1 };
    },
  },
});
