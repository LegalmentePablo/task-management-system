<script setup>
defineProps({
  status: { type: String, required: true },
});

const labels = {
  pending: 'Pending',
  in_progress: 'In progress',
  completed: 'Completed',
  cancelled: 'Cancelled',
};
</script>

<template>
  <span :class="`badge-${status}`">{{ labels[status] ?? status }}</span>
</template>
