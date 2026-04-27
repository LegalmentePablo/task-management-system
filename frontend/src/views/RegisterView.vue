<script setup>
import { reactive, ref } from 'vue';
import { useRouter, RouterLink } from 'vue-router';
import { register } from '@/services/authApi';
import { useAuthStore } from '@/stores/auth';
import { useApiErrors } from '@/composables/useApiErrors';
import FieldError from '@/components/shared/FieldError.vue';

const auth = useAuthStore();
const router = useRouter();
const submitting = ref(false);
const { generalError, fieldErrors, applyAxiosError, clear } = useApiErrors();

const form = reactive({ email: '', fullName: '', password: '' });

async function handleSubmit() {
  clear();
  submitting.value = true;
  try {
    await register(form);
    await auth.login({ email: form.email, password: form.password });
    router.replace('/tasks');
  } catch (err) {
    applyAxiosError(err);
  } finally {
    submitting.value = false;
  }
}
</script>

<template>
  <div class="max-w-md mx-auto bg-white rounded-lg shadow-sm border border-slate-200 p-6">
    <h1 class="text-xl font-semibold mb-6">Create account</h1>

    <form class="space-y-4" novalidate @submit.prevent="handleSubmit">
      <div>
        <label class="field-label" for="reg-name">Full name</label>
        <input id="reg-name" v-model="form.fullName" class="field-input" required />
        <FieldError :messages="fieldErrors('fullName')" />
      </div>
      <div>
        <label class="field-label" for="reg-email">Email</label>
        <input id="reg-email" v-model="form.email" type="email" class="field-input" required />
        <FieldError :messages="fieldErrors('email')" />
      </div>
      <div>
        <label class="field-label" for="reg-password">Password</label>
        <input id="reg-password" v-model="form.password" type="password" class="field-input" required />
        <p class="text-xs text-slate-500 mt-1">10+ characters with upper, lower, digit and symbol.</p>
        <FieldError :messages="fieldErrors('password')" />
      </div>

      <p v-if="generalError" class="text-sm text-rose-600">{{ generalError }}</p>

      <button class="btn-primary w-full" :disabled="submitting" type="submit">
        {{ submitting ? 'Creating…' : 'Create account' }}
      </button>

      <p class="text-sm text-slate-600 text-center">
        Already have an account?
        <RouterLink to="/login" class="text-brand-600 hover:underline">Sign in</RouterLink>
      </p>
    </form>
  </div>
</template>
