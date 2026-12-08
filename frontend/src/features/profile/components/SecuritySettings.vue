<template>
  <v-card elevation="2" rounded="lg" class="mt-4">
    <v-card-title class="px-4 py-3">
      <div class="d-flex align-center">
        <v-icon class="me-2" color="primary">mdi-shield-lock</v-icon>
        <h2 class="text-h6 font-weight-bold mb-0">Account Security</h2>
      </div>
    </v-card-title>
    <v-divider />
    <v-card-text class="pa-6">
      <v-alert v-if="recoveryCodes.length" type="warning" variant="tonal" class="mb-5">
        <div class="font-weight-medium mb-2">Save your recovery codes</div>
        <div class="text-body-2 mb-3">These codes are shown only once and can be used if you lose access to your authenticator.</div>
        <v-textarea :model-value="recoveryCodes.join('\n')" readonly rows="4" variant="outlined" hide-details />
      </v-alert>

      <div class="d-flex align-center justify-space-between flex-wrap ga-3 mb-4">
        <div>
          <div class="font-weight-medium">Two-factor authentication</div>
          <div class="text-body-2 text-medium-emphasis">
            {{ auth.user?.two_factor_enabled ? 'Enabled for this account.' : 'Add an authenticator code at sign-in.' }}
          </div>
        </div>
        <v-chip :color="auth.user?.two_factor_enabled ? 'success' : 'grey'" variant="tonal">
          {{ auth.user?.two_factor_enabled ? 'Enabled' : 'Disabled' }}
        </v-chip>
      </div>

      <template v-if="!auth.user?.two_factor_enabled">
        <v-btn v-if="!setup" color="primary" variant="outlined" @click="startSetup" :loading="loading">
          Set up authenticator
        </v-btn>
        <div v-else>
          <v-alert type="info" variant="tonal" class="mb-4">
            Add this secret to your authenticator app, then enter the six-digit code it generates.
          </v-alert>
          <v-text-field :model-value="setup.secret" label="Setup key" readonly variant="outlined" class="mb-3" />
          <v-textarea :model-value="setup.otpauth_url" label="Authenticator URI" readonly rows="2" variant="outlined" class="mb-3" />
          <v-text-field v-model="setupCode" label="Authenticator code" inputmode="numeric" maxlength="6" variant="outlined" class="mb-3" />
          <div class="d-flex ga-2">
            <v-btn color="primary" @click="confirmSetup" :loading="loading">Enable 2FA</v-btn>
            <v-btn variant="text" @click="cancelSetup" :disabled="loading">Cancel</v-btn>
          </div>
        </div>
      </template>

      <template v-else>
        <v-btn color="error" variant="outlined" @click="disableDialog = true">Disable 2FA</v-btn>
      </template>

      <v-divider class="my-6" />
      <div class="font-weight-medium mb-3">Change password</div>
      <v-form @submit.prevent="submitPassword">
        <v-text-field v-model="currentPassword" label="Current password" type="password" autocomplete="current-password" variant="outlined" class="mb-3" />
        <v-text-field v-model="newPassword" label="New password" type="password" autocomplete="new-password" variant="outlined" class="mb-3" />
        <v-text-field v-model="newPasswordConfirmation" label="Confirm new password" type="password" autocomplete="new-password" :error-messages="passwordError" variant="outlined" class="mb-3" />
        <v-btn type="submit" color="primary" :loading="passwordLoading">Change password</v-btn>
      </v-form>
    </v-card-text>
  </v-card>

  <v-dialog v-model="disableDialog" max-width="480">
    <v-card>
      <v-card-title>Disable two-factor authentication</v-card-title>
      <v-card-text>
        <v-text-field v-model="disablePassword" label="Current password" type="password" variant="outlined" class="mb-3" />
        <v-text-field v-model="disableCode" label="Authenticator or recovery code" variant="outlined" />
      </v-card-text>
      <v-card-actions>
        <v-spacer />
        <v-btn variant="text" @click="disableDialog = false">Cancel</v-btn>
        <v-btn color="error" :loading="loading" @click="disable">Disable</v-btn>
      </v-card-actions>
    </v-card>
  </v-dialog>
</template>

<script setup lang="ts">
import { ref } from 'vue'
import { useAuthStore } from '@/stores/auth'
import {
  beginTwoFactorSetup,
  changePassword,
  confirmTwoFactorSetup,
  disableTwoFactor,
} from '@/features/auth/composables/useAuth'
import { useNotification } from '@/composables'

const auth = useAuthStore()
const notification = useNotification()
const loading = ref(false)
const passwordLoading = ref(false)
const setup = ref<{ secret: string; otpauth_url: string } | null>(null)
const setupCode = ref('')
const recoveryCodes = ref<string[]>([])
const disableDialog = ref(false)
const disablePassword = ref('')
const disableCode = ref('')
const currentPassword = ref('')
const newPassword = ref('')
const newPasswordConfirmation = ref('')
const passwordError = ref('')

const startSetup = async () => {
  loading.value = true
  try {
    setup.value = await beginTwoFactorSetup()
  } catch (err: unknown) {
    const response = err as { response?: { data?: { message?: string } } }
    notification.showError(response.response?.data?.message || 'Unable to start 2FA setup.')
  } finally {
    loading.value = false
  }
}

const confirmSetup = async () => {
  if (!/^\d{6}$/.test(setupCode.value)) {
    notification.showError('Enter the six-digit authenticator code.')
    return
  }
  loading.value = true
  try {
    const result = await confirmTwoFactorSetup(setupCode.value)
    recoveryCodes.value = result.recovery_codes
    setup.value = null
    setupCode.value = ''
    await auth.fetchUser()
    notification.showSuccess('Two-factor authentication enabled.')
  } catch (err: unknown) {
    const response = err as { response?: { data?: { message?: string } } }
    notification.showError(response.response?.data?.message || 'Invalid authenticator code.')
  } finally {
    loading.value = false
  }
}

const cancelSetup = () => {
  setup.value = null
  setupCode.value = ''
}

const disable = async () => {
  loading.value = true
  try {
    await disableTwoFactor(disablePassword.value, disableCode.value)
    disableDialog.value = false
    disablePassword.value = ''
    disableCode.value = ''
    await auth.fetchUser()
    notification.showSuccess('Two-factor authentication disabled.')
  } catch (err: unknown) {
    const response = err as { response?: { data?: { message?: string } } }
    notification.showError(response.response?.data?.message || 'Unable to disable 2FA.')
  } finally {
    loading.value = false
  }
}

const submitPassword = async () => {
  passwordError.value = ''
  if (newPassword.value.length < 12) {
    passwordError.value = 'Password must be at least 12 characters.'
    return
  }
  if (newPassword.value !== newPasswordConfirmation.value) {
    passwordError.value = 'Passwords do not match.'
    return
  }
  passwordLoading.value = true
  try {
    await changePassword({
      current_password: currentPassword.value,
      password: newPassword.value,
      password_confirmation: newPasswordConfirmation.value,
    })
    currentPassword.value = ''
    newPassword.value = ''
    newPasswordConfirmation.value = ''
    notification.showSuccess('Password changed successfully.')
  } catch (err: unknown) {
    const response = err as { response?: { data?: { message?: string; errors?: Record<string, string[]> } } }
    passwordError.value = Object.values(response.response?.data?.errors || {})[0]?.[0]
      || response.response?.data?.message
      || 'Unable to change password.'
  } finally {
    passwordLoading.value = false
  }
}
</script>
