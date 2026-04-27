<script setup>
import { onMounted, reactive, ref } from 'vue';
import { useRouter, useRoute, RouterLink } from 'vue-router';
import { listUsers } from '@/services/usersApi';
import { useTasksStore } from '@/stores/tasks';
import { useCategoriesStore } from '@/stores/categories';
import { useAuthStore } from '@/stores/auth';
import { useApiErrors } from '@/composables/useApiErrors';
import FieldError from '@/components/shared/FieldError.vue';

const props = defineProps({ id: { type: [String, Number], default: null } });

const route = useRoute();
const router = useRouter();
const tasksStore = useTasksStore();
const categoriesStore = useCategoriesStore();
const auth = useAuthStore();
const { generalError, fieldErrors, applyAxiosError, clear } = useApiErrors();

const isEdit = Boolean(props.id ?? route.params.id);
const taskId = props.id ?? route.params.id;
const submitting = ref(false);
const users = ref([]);

const form = reactive({
  title: '',
  description: '',
  status: 'pending',
  priority: 'medium',
  dueDate: '',
  assignedToId: '',
  categoryIds: [],
});

onMounted(async () => {
  await categoriesStore.ensureLoaded();

  if (auth.currentUser?.roles?.includes('ROLE_ADMIN')) {
    try {
      const response = await listUsers();
      users.value = response.data;
    } catch {
      users.value = [];
    }
  }

  if (isEdit) {
    const existing = await tasksStore.fetchOne(Number(taskId));
    form.title = existing.title;
    form.description = existing.description ?? '';
    form.status = existing.status;
    form.priority = existing.priority;
    form.dueDate = existing.due_date ?? '';
    form.assignedToId = existing.assigned_to?.id ? String(existing.assigned_to.id) : '';
    form.categoryIds = existing.categories.map((c) => c.id);
  }
});

async function handleSubmit() {
  clear();

  if (form.title.trim().length < 3) {
    applyAxiosError({ response: { data: { errors: { fields: { title: ['Title must be at least 3 characters.'] }, message: 'Validation failed.' } } } });
    return;
  }

  submitting.value = true;
  const payload = {
    title: form.title.trim(),
    description: form.description.trim() === '' ? null : form.description.trim(),
    status: form.status,
    priority: form.priority,
    dueDate: form.dueDate || null,
    assignedToId: form.assignedToId === '' ? null : form.assignedToId,
    categoryIds: form.categoryIds.map(Number),
  };

  try {
    if (isEdit) {
      await tasksStore.update(Number(taskId), payload);
    } else {
      await tasksStore.create(payload);
    }
    router.replace('/tasks');
  } catch (err) {
    applyAxiosError(err);
  } finally {
    submitting.value = false;
  }
}
</script>

<template>
  <section class="max-w-2xl mx-auto bg-white border border-slate-200 rounded-md p-6 space-y-5">
    <header class="flex items-center justify-between">
      <h1 class="text-xl font-semibold">{{ isEdit ? 'Edit task' : 'New task' }}</h1>
      <RouterLink to="/tasks" class="text-sm text-brand-600 hover:underline">Back to list</RouterLink>
    </header>

    <form class="space-y-4" novalidate @submit.prevent="handleSubmit">
      <div>
        <label class="field-label" for="task-title">Title</label>
        <input id="task-title" v-model="form.title" class="field-input" required />
        <FieldError :messages="fieldErrors('title')" />
      </div>

      <div>
        <label class="field-label" for="task-desc">Description</label>
        <textarea id="task-desc" v-model="form.description" class="field-input" rows="4" />
        <FieldError :messages="fieldErrors('description')" />
      </div>

      <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
        <div>
          <label class="field-label">Status</label>
          <select v-model="form.status" class="field-input">
            <option value="pending">Pending</option>
            <option value="in_progress">In progress</option>
            <option value="completed">Completed</option>
            <option value="cancelled">Cancelled</option>
          </select>
        </div>
        <div>
          <label class="field-label">Priority</label>
          <select v-model="form.priority" class="field-input">
            <option value="low">Low</option>
            <option value="medium">Medium</option>
            <option value="high">High</option>
            <option value="critical">Critical</option>
          </select>
        </div>
        <div>
          <label class="field-label">Due date</label>
          <input v-model="form.dueDate" type="date" class="field-input" />
          <FieldError :messages="fieldErrors('dueDate')" />
        </div>
      </div>

      <div v-if="users.length">
        <label class="field-label">Assignee</label>
        <select v-model="form.assignedToId" class="field-input">
          <option value="">Unassigned</option>
          <option v-for="u in users" :key="u.id" :value="String(u.id)">{{ u.full_name }} ({{ u.email }})</option>
        </select>
        <FieldError :messages="fieldErrors('assignedToId')" />
      </div>

      <div>
        <label class="field-label">Categories</label>
        <div class="flex flex-wrap gap-2">
          <label v-for="cat in categoriesStore.items" :key="cat.id" class="inline-flex items-center gap-1 text-sm border border-slate-200 rounded-md px-2 py-1 cursor-pointer">
            <input v-model="form.categoryIds" type="checkbox" :value="cat.id" />
            <span>{{ cat.name }}</span>
          </label>
        </div>
      </div>

      <p v-if="generalError" class="text-sm text-rose-600">{{ generalError }}</p>

      <div class="flex justify-end gap-2">
        <button class="btn-secondary" type="button" @click="router.back()">Cancel</button>
        <button class="btn-primary" :disabled="submitting" type="submit">
          {{ submitting ? 'Saving…' : isEdit ? 'Save changes' : 'Create task' }}
        </button>
      </div>
    </form>
  </section>
</template>
