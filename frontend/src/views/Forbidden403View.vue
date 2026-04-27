<script setup>
import { RouterLink } from 'vue-router';
</script>

<template>
  <div class="text-center py-16 space-y-3">
    <p class="text-7xl font-bold text-brand-600">403</p>
    <p class="text-slate-700 font-medium">Forbidden</p>
    <p class="text-slate-600">Your account does not have permission to access this page.</p>
    <RouterLink to="/tasks" class="btn-primary inline-block">Back to tasks</RouterLink>
  </div>
</template>
