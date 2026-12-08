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
            <div class="text-h4 font-weight-medium mb-2 text-center">Reset password</div>
            <p class="text-body-2 text-medium-emphasis text-center mb-6">
              Enter your email and we will send you a secure password reset link.
            </p>

            <v-alert v-if="sent" type="success" variant="tonal" class="mb-4">
              If an account exists for that email, a reset link has been sent.
            </v-alert>

            <v-form v-else @submit.prevent="submit">
              <v-text-field
                v-model="email"
                label="Email address"
                type="email"
                autocomplete="email"
                prepend-inner-icon="mdi-email-outline"
                :error-messages="error"
                variant="outlined"
                class="mb-4"
              />
              <v-btn type="submit" color="primary" block :loading="loading">
                Send reset link
              </v-btn>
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
import { requestPasswordReset } from '@/features/auth/composables/useAuth'

const email = ref('')
const error = ref('')
const sent = ref(false)
const loading = ref(false)

const submit = async () => {
  error.value = ''
  if (!email.value) {
    error.value = 'Email address is required.'
    return
  }

  loading.value = true
  try {
    await requestPasswordReset(email.value)
    sent.value = true
  } catch (err: unknown) {
    const response = err as { response?: { data?: { message?: string } } }
    error.value = response.response?.data?.message || 'Unable to send the reset link.'
  } finally {
    loading.value = false
  }
}
</script>
