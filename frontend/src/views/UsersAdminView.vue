<script setup>
import { onMounted, ref } from 'vue';
import { listUsers, updateUserRoles } from '@/services/usersApi';
import { useApiErrors } from '@/composables/useApiErrors';

const users = ref([]);
const loading = ref(false);
const { generalError, applyAxiosError, clear } = useApiErrors();

onMounted(async () => {
  clear();
  loading.value = true;
  try {
    const response = await listUsers();
    users.value = response.data;
  } catch (err) {
    applyAxiosError(err);
  } finally {
    loading.value = false;
  }
});

async function toggleAdmin(user) {
  clear();
  const nextRoles = user.roles.includes('ROLE_ADMIN')
    ? ['ROLE_USER']
    : ['ROLE_USER', 'ROLE_ADMIN'];
  try {
    const response = await updateUserRoles(user.id, nextRoles);
    Object.assign(user, response.data);
  } catch (err) {
    applyAxiosError(err);
  }
}
</script>

<template>
  <section class="space-y-4">
    <h1 class="text-2xl font-semibold">Users</h1>

    <p v-if="generalError" class="text-sm text-rose-600">{{ generalError }}</p>

    <div class="bg-white border border-slate-200 rounded-md overflow-x-auto">
      <table class="min-w-full divide-y divide-slate-200 text-sm">
        <thead class="bg-slate-50 text-slate-700">
          <tr>
            <th class="px-3 py-2 text-left">Name</th>
            <th class="px-3 py-2 text-left">Email</th>
            <th class="px-3 py-2 text-left">Roles</th>
            <th class="px-3 py-2 text-right">Actions</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
          <tr v-if="loading">
            <td colspan="4" class="px-3 py-6 text-center text-slate-500">Loading…</td>
          </tr>
          <tr v-for="user in users" :key="user.id">
            <td class="px-3 py-2">{{ user.full_name }}</td>
            <td class="px-3 py-2">{{ user.email }}</td>
            <td class="px-3 py-2">{{ user.roles.join(', ') }}</td>
            <td class="px-3 py-2 text-right">
              <button class="btn-secondary" @click="toggleAdmin(user)">
                {{ user.roles.includes('ROLE_ADMIN') ? 'Revoke admin' : 'Make admin' }}
              </button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </section>
</template>
