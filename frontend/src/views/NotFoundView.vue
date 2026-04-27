<script setup>
import { RouterLink } from 'vue-router';
</script>

<template>
  <div class="text-center py-16 space-y-3">
    <p class="text-7xl font-bold text-brand-600">404</p>
    <p class="text-slate-600">The page you are looking for is not available.</p>
    <RouterLink to="/" class="btn-primary inline-block">Back home</RouterLink>
  </div>
</template>
