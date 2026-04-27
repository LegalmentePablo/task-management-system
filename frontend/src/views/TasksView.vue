<script setup>
import { onMounted, onBeforeUnmount, ref, watch } from 'vue';
import { storeToRefs } from 'pinia';
import { RouterLink } from 'vue-router';
import { useTasksStore } from '@/stores/tasks';
import StatusBadge from '@/components/shared/StatusBadge.vue';
import PriorityTag from '@/components/shared/PriorityTag.vue';
import { mountSortableTable } from '@/jquery-modules/sortableTable';
import { exportRowsAsCsv, flashElement } from '@/jquery-modules/exporter';

const tasksStore = useTasksStore();
const { items, loading, error, total, filters } = storeToRefs(tasksStore);

const tableRef = ref(null);
let teardown = null;

const STATUS_OPTIONS = ['', 'pending', 'in_progress', 'completed', 'cancelled'];
const PRIORITY_OPTIONS = ['', 'low', 'medium', 'high', 'critical'];

onMounted(async () => {
  await tasksStore.load();

  teardown = mountSortableTable(tableRef.value, ({ key, direction }) => {
    tasksStore.filters = { ...tasksStore.filters, sort: key, order: direction, page: 1 };
    tasksStore.load();
  });
});

onBeforeUnmount(() => {
  if (teardown) teardown();
});

watch(
  () => [filters.value.status, filters.value.priority, filters.value.search],
  () => tasksStore.load(),
  { deep: false },
);

async function quickStatus(taskId, nextStatus) {
  await tasksStore.setStatus(taskId, nextStatus);
  flashElement(`#task-row-${taskId}`, 'success');
}

async function removeTask(taskId) {
  if (!confirm('Delete this task? This cannot be undone.')) return;
  await tasksStore.remove(taskId);
}

function exportVisible() {
  if (items.value.length === 0) return;
  const rows = items.value.map((task) => ({
    id: task.id,
    title: task.title,
    status: task.status,
    priority: task.priority,
    due_date: task.due_date ?? '',
    assigned_to: task.assigned_to?.full_name ?? '',
    created_at: task.created_at,
  }));
  exportRowsAsCsv(rows, `tasks-page-${filters.value.page}.csv`);
}
</script>

<template>
  <section class="space-y-4">
    <div class="flex flex-wrap gap-3 items-end justify-between">
      <h1 class="text-2xl font-semibold">Tasks</h1>
      <div class="flex gap-2">
        <button class="btn-secondary" :disabled="!items.length" @click="exportVisible">Export CSV</button>
        <RouterLink to="/tasks/new" class="btn-primary">New task</RouterLink>
      </div>
    </div>

    <div class="bg-white border border-slate-200 rounded-md p-4 grid gap-3 md:grid-cols-4">
      <div>
        <label class="field-label">Status</label>
        <select v-model="filters.status" class="field-input">
          <option v-for="opt in STATUS_OPTIONS" :key="`s-${opt}`" :value="opt">{{ opt || 'All' }}</option>
        </select>
      </div>
      <div>
        <label class="field-label">Priority</label>
        <select v-model="filters.priority" class="field-input">
          <option v-for="opt in PRIORITY_OPTIONS" :key="`p-${opt}`" :value="opt">{{ opt || 'All' }}</option>
        </select>
      </div>
      <div class="md:col-span-2">
        <label class="field-label">Search</label>
        <input v-model="filters.search" type="search" class="field-input" placeholder="Title or description…" />
      </div>
    </div>

    <div v-if="error" class="rounded-md bg-rose-50 border border-rose-200 p-3 text-sm text-rose-700">
      {{ error }}
    </div>

    <div class="bg-white border border-slate-200 rounded-md overflow-x-auto">
      <table ref="tableRef" class="min-w-full divide-y divide-slate-200 text-sm">
        <thead class="bg-slate-50 text-slate-700">
          <tr>
            <th class="px-3 py-2 text-left" data-sort-key="title">Title</th>
            <th class="px-3 py-2 text-left" data-sort-key="status">Status</th>
            <th class="px-3 py-2 text-left" data-sort-key="priority">Priority</th>
            <th class="px-3 py-2 text-left" data-sort-key="dueDate">Due</th>
            <th class="px-3 py-2 text-left">Assignee</th>
            <th class="px-3 py-2 text-right">Actions</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
          <tr v-if="loading">
            <td colspan="6" class="px-3 py-6 text-center text-slate-500">Loading…</td>
          </tr>
          <tr v-else-if="items.length === 0">
            <td colspan="6" class="px-3 py-6 text-center text-slate-500">No tasks match the current filters.</td>
          </tr>
          <tr v-for="task in items" :id="`task-row-${task.id}`" :key="task.id" class="transition-colors">
            <td class="px-3 py-2">
              <RouterLink :to="`/tasks/${task.id}/edit`" class="text-brand-700 hover:underline">{{ task.title }}</RouterLink>
            </td>
            <td class="px-3 py-2"><StatusBadge :status="task.status" /></td>
            <td class="px-3 py-2"><PriorityTag :priority="task.priority" /></td>
            <td class="px-3 py-2">{{ task.due_date ?? '—' }}</td>
            <td class="px-3 py-2">{{ task.assigned_to?.full_name ?? 'Unassigned' }}</td>
            <td class="px-3 py-2 text-right space-x-1">
              <button v-if="task.status !== 'completed'" class="btn-secondary" @click="quickStatus(task.id, 'completed')">Complete</button>
              <button class="btn-danger" @click="removeTask(task.id)">Delete</button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <div class="flex items-center justify-between text-sm text-slate-500">
      <span>Total: {{ total }}</span>
      <div class="flex gap-2">
        <button class="btn-secondary" :disabled="filters.page <= 1" @click="filters.page--; tasksStore.load();">Prev</button>
        <span>Page {{ filters.page }}</span>
        <button class="btn-secondary" :disabled="filters.page * filters.limit >= total" @click="filters.page++; tasksStore.load();">Next</button>
      </div>
    </div>
  </section>
</template>
