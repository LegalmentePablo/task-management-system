<script setup>
import { RouterView, RouterLink, useRouter } from 'vue-router';
import { storeToRefs } from 'pinia';
import { useAuthStore } from '@/stores/auth';

const auth = useAuthStore();
const router = useRouter();
const { currentUser, isAuthenticated } = storeToRefs(auth);

async function handleLogout() {
  await auth.logout();
  router.push({ name: 'login' });
}
</script>

<template>
  <div class="min-h-screen flex flex-col">
    <header class="bg-white border-b border-slate-200 shadow-sm">
      <div class="max-w-6xl mx-auto px-4 py-3 flex items-center justify-between">
        <RouterLink to="/" class="text-lg font-semibold text-brand-700">Task Management</RouterLink>

        <nav v-if="isAuthenticated" class="flex items-center gap-4 text-sm">
          <RouterLink to="/tasks" class="text-slate-600 hover:text-slate-900">Tasks</RouterLink>
          <RouterLink to="/reports" class="text-slate-600 hover:text-slate-900">Reports</RouterLink>
          <RouterLink v-if="currentUser?.roles?.includes('ROLE_ADMIN')" to="/admin/users" class="text-slate-600 hover:text-slate-900">Users</RouterLink>
          <span class="text-slate-500">{{ currentUser?.full_name }}</span>
          <button class="btn-secondary" @click="handleLogout">Logout</button>
        </nav>
      </div>
    </header>

    <main class="flex-1 max-w-6xl mx-auto w-full px-4 py-6">
      <RouterView />
    </main>

    <footer class="border-t border-slate-200 bg-white">
      <div class="max-w-6xl mx-auto px-4 py-3 text-xs text-slate-500">
        Task Management System
      </div>
    </footer>
  </div>
</template>
