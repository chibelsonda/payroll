<template>
  <v-container class="auth-page fill-height" fluid>
    <v-row align="center" justify="center">
      <v-col cols="12" sm="10" md="5" lg="4">
        <v-card class="auth-card" rounded="xl">
          <v-card-text class="pa-8">
            <div class="auth-brand mb-7">
              <div class="brand-mark"><v-icon size="22">mdi-chart-box-outline</v-icon></div>
              <div>
                <div class="brand-name">PeopleOps</div>
                <div class="brand-caption">HR & Payroll</div>
              </div>
            </div>
            <div class="text-h4 font-weight-medium mb-2 text-center">Choose a new password</div>
            <p class="text-body-2 text-medium-emphasis text-center mb-6">
              Use a strong password with at least 12 characters.
            </p>

            <v-alert v-if="success" type="success" variant="tonal" class="mb-4">
              Your password has been reset. You can now log in.
            </v-alert>

            <v-form v-else @submit.prevent="submit">
              <v-text-field v-model="email" label="Email address" type="email" variant="outlined" class="mb-3" />
              <v-text-field
                v-model="password"
                label="New password"
                type="password"
                autocomplete="new-password"
                variant="outlined"
                class="mb-3"
              />
              <v-text-field
                v-model="passwordConfirmation"
                label="Confirm new password"
                type="password"
                autocomplete="new-password"
                variant="outlined"
                :error-messages="error"
                class="mb-4"
              />
              <v-btn type="submit" color="primary" block :loading="loading">Reset password</v-btn>
            </v-form>

            <div class="text-center mt-6">
              <router-link to="/login" class="text-primary text-decoration-none">Back to login</router-link>
            </div>
          </v-card-text>
        </v-card>
      </v-col>
    </v-row>
  </v-container>
</template>

<script setup lang="ts">
import { ref } from 'vue'
import { useRoute } from 'vue-router'
import { resetPassword } from '@/features/auth/composables/useAuth'

const route = useRoute()
const email = ref((route.query.email as string | undefined) || '')
const token = ref((route.query.token as string | undefined) || '')
const password = ref('')
const passwordConfirmation = ref('')
const error = ref('')
const success = ref(false)
const loading = ref(false)

const submit = async () => {
  error.value = ''
  if (!token.value || !email.value) {
    error.value = 'This reset link is incomplete or invalid.'
    return
  }
  if (password.value.length < 12) {
    error.value = 'Password must be at least 12 characters.'
    return
  }
  if (password.value !== passwordConfirmation.value) {
    error.value = 'Passwords do not match.'
    return
  }

  loading.value = true
  try {
    await resetPassword({
      token: token.value,
      email: email.value,
      password: password.value,
      password_confirmation: passwordConfirmation.value,
    })
    success.value = true
  } catch (err: unknown) {
    const response = err as { response?: { data?: { message?: string; errors?: Record<string, string[]> } } }
    error.value = Object.values(response.response?.data?.errors || {})[0]?.[0]
      || response.response?.data?.message
      || 'Unable to reset the password.'
  } finally {
    loading.value = false
  }
}
</script>
