<script setup>
import { ref } from 'vue';
import { RouterLink } from 'vue-router';
import { forgotPassword } from '@/services/authApi';
import { useApiErrors } from '@/composables/useApiErrors';
import FieldError from '@/components/shared/FieldError.vue';

const email = ref('');
const submitting = ref(false);
const submitted = ref(false);
const { generalError, fieldErrors, applyAxiosError, clear } = useApiErrors();

async function handleSubmit() {
  clear();
  submitting.value = true;
  try {
    await forgotPassword(email.value);
    submitted.value = true;
  } catch (err) {
    applyAxiosError(err);
  } finally {
    submitting.value = false;
  }
}
</script>

<template>
  <div class="max-w-md mx-auto bg-white rounded-lg shadow-sm border border-slate-200 p-6">
    <h1 class="text-xl font-semibold mb-4">Forgot password</h1>

    <p v-if="submitted" class="text-sm text-emerald-700 bg-emerald-50 rounded-md p-3">
      If an account exists for that email, a reset link has been issued. Check your application logs in development.
    </p>

    <form v-else class="space-y-4" novalidate @submit.prevent="handleSubmit">
      <div>
        <label class="field-label" for="forgot-email">Email</label>
        <input id="forgot-email" v-model="email" type="email" class="field-input" required />
        <FieldError :messages="fieldErrors('email')" />
      </div>

      <p v-if="generalError" class="text-sm text-rose-600">{{ generalError }}</p>

      <button class="btn-primary w-full" :disabled="submitting" type="submit">
        {{ submitting ? 'Sending…' : 'Send reset link' }}
      </button>

      <p class="text-sm text-center">
        <RouterLink to="/login" class="text-brand-600 hover:underline">Back to sign in</RouterLink>
      </p>
    </form>
  </div>
</template>
