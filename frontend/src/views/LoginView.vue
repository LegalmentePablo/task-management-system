<script setup>
import { reactive, ref } from 'vue';
import { useRouter, useRoute, RouterLink } from 'vue-router';
import { useAuthStore } from '@/stores/auth';
import { useApiErrors } from '@/composables/useApiErrors';
import FieldError from '@/components/shared/FieldError.vue';

const auth = useAuthStore();
const router = useRouter();
const route = useRoute();
const submitting = ref(false);
const { generalError, fieldErrors, applyAxiosError, clear } = useApiErrors();

const form = reactive({ email: '', password: '' });

async function handleSubmit() {
  clear();
  submitting.value = true;
  try {
    await auth.login(form);
    const redirect = typeof route.query.redirect === 'string' ? route.query.redirect : '/tasks';
    router.replace(redirect);
  } catch (err) {
    applyAxiosError(err);
  } finally {
    submitting.value = false;
  }
}
</script>

<template>
  <div class="max-w-md mx-auto bg-white rounded-lg shadow-sm border border-slate-200 p-6">
    <h1 class="text-xl font-semibold mb-6">Sign in</h1>

    <form class="space-y-4" novalidate @submit.prevent="handleSubmit">
      <div>
        <label class="field-label" for="email">Email</label>
        <input id="email" v-model="form.email" type="email" class="field-input" required autocomplete="email" />
        <FieldError :messages="fieldErrors('email')" />
      </div>

      <div>
        <label class="field-label" for="password">Password</label>
        <input id="password" v-model="form.password" type="password" class="field-input" required autocomplete="current-password" />
        <FieldError :messages="fieldErrors('password')" />
      </div>

      <p v-if="generalError" class="text-sm text-rose-600">{{ generalError }}</p>

      <button class="btn-primary w-full" :disabled="submitting" type="submit">
        {{ submitting ? 'Signing in…' : 'Sign in' }}
      </button>

      <div class="text-sm text-slate-600 flex justify-between pt-2">
        <RouterLink to="/register" class="text-brand-600 hover:underline">Create account</RouterLink>
        <RouterLink to="/forgot-password" class="text-brand-600 hover:underline">Forgot password?</RouterLink>
      </div>
    </form>
  </div>
</template>
