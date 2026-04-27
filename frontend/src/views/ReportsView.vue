<script setup>
import { reactive, ref } from 'vue';
import { downloadCsvReport, downloadPdfReport, fetchReport } from '@/services/reportsApi';
import StatusBadge from '@/components/shared/StatusBadge.vue';
import PriorityTag from '@/components/shared/PriorityTag.vue';
import { useApiErrors } from '@/composables/useApiErrors';

const filters = reactive({ from: '', to: '', status: '', priority: '' });
const loading = ref(false);
const rows = ref([]);
const meta = ref({ count: 0 });
const { generalError, applyAxiosError, clear } = useApiErrors();

function buildParams() {
  const params = {};
  if (filters.from) params.from = filters.from;
  if (filters.to) params.to = filters.to;
  if (filters.status) params.status = filters.status;
  if (filters.priority) params.priority = filters.priority;
  return params;
}

async function runReport() {
  clear();
  loading.value = true;
  try {
    const response = await fetchReport(buildParams());
    rows.value = response.data;
    meta.value = response.meta;
  } catch (err) {
    applyAxiosError(err);
    rows.value = [];
  } finally {
    loading.value = false;
  }
}

function triggerDownload(blob, filename) {
  const url = URL.createObjectURL(blob);
  const a = document.createElement('a');
  a.href = url;
  a.download = filename;
  document.body.appendChild(a);
  a.click();
  a.remove();
  URL.revokeObjectURL(url);
}

async function downloadCsv() {
  clear();
  try {
    const response = await downloadCsvReport(buildParams());
    const blob = new Blob([response.data], { type: 'text/csv;charset=utf-8;' });
    triggerDownload(blob, `report-${new Date().toISOString().slice(0, 10)}.csv`);
  } catch (err) {
    applyAxiosError(err);
  }
}

async function downloadPdf() {
  clear();
  try {
    const response = await downloadPdfReport(buildParams());
    const blob = new Blob([response.data], { type: 'application/pdf' });
    triggerDownload(blob, `report-${new Date().toISOString().slice(0, 10)}.pdf`);
  } catch (err) {
    applyAxiosError(err);
  }
}
</script>

<template>
  <section class="space-y-4">
    <h1 class="text-2xl font-semibold">Reports</h1>

    <div class="bg-white border border-slate-200 rounded-md p-4 grid gap-3 md:grid-cols-5">
      <div>
        <label class="field-label">From</label>
        <input v-model="filters.from" type="date" class="field-input" />
      </div>
      <div>
        <label class="field-label">To</label>
        <input v-model="filters.to" type="date" class="field-input" />
      </div>
      <div>
        <label class="field-label">Status</label>
        <select v-model="filters.status" class="field-input">
          <option value="">All</option>
          <option value="pending">Pending</option>
          <option value="in_progress">In progress</option>
          <option value="completed">Completed</option>
          <option value="cancelled">Cancelled</option>
        </select>
      </div>
      <div>
        <label class="field-label">Priority</label>
        <select v-model="filters.priority" class="field-input">
          <option value="">All</option>
          <option value="low">Low</option>
          <option value="medium">Medium</option>
          <option value="high">High</option>
          <option value="critical">Critical</option>
        </select>
      </div>
      <div class="flex items-end gap-2">
        <button class="btn-primary" :disabled="loading" @click="runReport">{{ loading ? 'Running…' : 'Run' }}</button>
        <button class="btn-secondary" :disabled="!rows.length" @click="downloadCsv">CSV</button>
        <button class="btn-secondary" :disabled="!rows.length" @click="downloadPdf">PDF</button>
      </div>
    </div>

    <p v-if="generalError" class="text-sm text-rose-600">{{ generalError }}</p>

    <div v-if="rows.length" class="bg-white border border-slate-200 rounded-md overflow-x-auto">
      <table class="min-w-full divide-y divide-slate-200 text-sm">
        <thead class="bg-slate-50 text-slate-700">
          <tr>
            <th class="px-3 py-2 text-left">Title</th>
            <th class="px-3 py-2 text-left">Status</th>
            <th class="px-3 py-2 text-left">Priority</th>
            <th class="px-3 py-2 text-left">Due</th>
            <th class="px-3 py-2 text-left">Assignee</th>
            <th class="px-3 py-2 text-left">Overdue</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
          <tr v-for="row in rows" :key="row.id">
            <td class="px-3 py-2">{{ row.title }}</td>
            <td class="px-3 py-2"><StatusBadge :status="row.status" /></td>
            <td class="px-3 py-2"><PriorityTag :priority="row.priority" /></td>
            <td class="px-3 py-2">{{ row.due_date ?? '—' }}</td>
            <td class="px-3 py-2">{{ row.assigned_to ?? 'Unassigned' }}</td>
            <td class="px-3 py-2">{{ row.overdue ? 'yes' : 'no' }}</td>
          </tr>
        </tbody>
      </table>
    </div>

    <p v-else class="text-sm text-slate-500">Adjust filters and run the report to see results.</p>
  </section>
</template>
