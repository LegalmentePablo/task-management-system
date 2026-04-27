<script setup>
import { reactive, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { resetPassword } from '@/services/authApi';
import { useApiErrors } from '@/composables/useApiErrors';
import FieldError from '@/components/shared/FieldError.vue';

const route = useRoute();
const router = useRouter();
const submitting = ref(false);
const { generalError, fieldErrors, applyAxiosError, clear } = useApiErrors();

const form = reactive({
  token: typeof route.query.token === 'string' ? route.query.token : '',
  password: '',
});

async function handleSubmit() {
  clear();
  submitting.value = true;
  try {
    await resetPassword(form.token, form.password);
    router.replace({ name: 'login' });
  } catch (err) {
    applyAxiosError(err);
  } finally {
    submitting.value = false;
  }
}
</script>

<template>
  <div class="max-w-md mx-auto bg-white rounded-lg shadow-sm border border-slate-200 p-6">
    <h1 class="text-xl font-semibold mb-4">Reset password</h1>

    <form class="space-y-4" novalidate @submit.prevent="handleSubmit">
      <div>
        <label class="field-label" for="rp-token">Reset token</label>
        <input id="rp-token" v-model="form.token" class="field-input" required />
        <FieldError :messages="fieldErrors('token')" />
      </div>
      <div>
        <label class="field-label" for="rp-pass">New password</label>
        <input id="rp-pass" v-model="form.password" type="password" class="field-input" required />
        <FieldError :messages="fieldErrors('password')" />
      </div>

      <p v-if="generalError" class="text-sm text-rose-600">{{ generalError }}</p>

      <button class="btn-primary w-full" :disabled="submitting" type="submit">
        {{ submitting ? 'Updating…' : 'Update password' }}
      </button>
    </form>
  </div>
</template>
