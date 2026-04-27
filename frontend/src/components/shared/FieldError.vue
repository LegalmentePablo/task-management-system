<script setup>
defineProps({
  messages: { type: Array, default: () => [] },
});
</script>

<template>
  <ul v-if="messages.length" class="mt-1 text-xs text-rose-600 space-y-0.5">
    <li v-for="(message, index) in messages" :key="index">{{ message }}</li>
  </ul>
</template>
