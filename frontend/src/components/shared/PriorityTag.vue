<script setup>
defineProps({
  priority: { type: String, required: true },
});

const labels = {
  low: 'Low',
  medium: 'Medium',
  high: 'High',
  critical: 'Critical',
};
</script>

<template>
  <span :class="`priority-${priority}`">{{ labels[priority] ?? priority }}</span>
</template>
