import { defineStore } from 'pinia';
import { listCategories } from '@/services/categoriesApi';

export const useCategoriesStore = defineStore('categories', {
  state: () => ({
    items: [],
    loaded: false,
  }),
  actions: {
    async ensureLoaded() {
      if (this.loaded) return;
      const response = await listCategories();
      this.items = response.data;
      this.loaded = true;
    },
  },
});
