<template>
  <v-container fluid class="payments-page pa-0">
    <v-row>
      <v-col cols="12">
        <v-card rounded="xl">
          <v-card-item class="px-6 pt-5">
            <v-card-title class="px-0">Payment history</v-card-title>
            <v-card-subtitle class="px-0">Review charges, payment methods, and refund activity.</v-card-subtitle>
          </v-card-item>

          <v-divider></v-divider>

          <v-card-text class="pa-0">
            <!-- Loading State -->
            <div v-if="isLoading" class="text-center py-8">
              <v-progress-circular indeterminate color="primary" size="48"></v-progress-circular>
              <p class="mt-3 text-body-2 text-medium-emphasis">Loading payments...</p>
            </div>

            <!-- Error State -->
            <v-alert
              v-else-if="error"
              type="error"
              variant="tonal"
              class="ma-4"
              rounded="lg"
            >
              <div class="d-flex align-center">
                <v-icon class="me-3">mdi-alert-circle</v-icon>
                <div class="flex-grow-1">
                  <div class="font-weight-medium">Failed to load payments</div>
                  <div class="text-caption">{{ error.message }}</div>
                </div>
                <v-btn variant="text" color="error" @click="refetch">Retry</v-btn>
              </div>
            </v-alert>

            <!-- Payments Table -->
            <v-data-table
              v-else
              :items="payments"
              :headers="headers"
              :loading="isLoading"
              density="compact"
              item-key="uuid"
              :items-per-page="15"
              :items-per-page-options="[10, 15, 25, 50]"
            >
              <template v-slot:item.amount="{ item }">
                <span class="font-weight-medium">
                  ₱{{ item.amount.toLocaleString() }}
                </span>
              </template>

              <template v-slot:item.method="{ item }">
                <v-chip
                  size="small"
                  :color="getMethodColor(item.method)"
                  variant="tonal"
                >
                  {{ item.method.toUpperCase() }}
                </v-chip>
              </template>

              <template v-slot:item.status="{ item }">
                <v-chip
                  size="small"
                  :color="getStatusColor(item.status)"
                  variant="tonal"
                >
                  {{ item.status.toUpperCase() }}
                </v-chip>
              </template>

              <template v-slot:item.actions="{ item }">
                <v-btn
                  v-if="item.status === 'paid' && !item.is_refunded"
                  size="small"
                  color="error"
                  variant="text"
                  prepend-icon="mdi-cash-refund"
                  @click="openRefund(item)"
                >
                  Refund
                </v-btn>
                <span v-else class="text-caption text-medium-emphasis">-</span>
              </template>

              <template v-slot:item.paid_at="{ item }">
                {{ item.paid_at ? new Date(item.paid_at).toLocaleString() : '-' }}
              </template>

              <template v-slot:item.created_at="{ item }">
                {{ new Date(item.created_at).toLocaleString() }}
              </template>
            </v-data-table>
          </v-card-text>
        </v-card>
      </v-col>
    </v-row>
  </v-container>

  <v-dialog v-model="refundDialog" max-width="480">
    <v-card>
      <v-card-title>Refund payment</v-card-title>
      <v-card-text>
        <p class="text-body-2 mb-4">
          This will request a refund from the payment provider and record it in the audit trail.
        </p>
        <v-text-field v-model="refundReason" label="Reason" variant="outlined" />
      </v-card-text>
      <v-card-actions>
        <v-spacer />
        <v-btn variant="text" @click="refundDialog = false" :disabled="isRefunding">Cancel</v-btn>
        <v-btn color="error" :loading="isRefunding" @click="submitRefund">Refund payment</v-btn>
      </v-card-actions>
    </v-card>
  </v-dialog>
</template>

<script setup lang="ts">
import { ref, computed } from 'vue'
import { usePayments, useRefundPayment } from '@/features/billing/composables/useBilling'
import { useNotification } from '@/composables'
import type { Payment } from '@/features/billing/types/billing'

const page = ref(1)
const { data, isLoading, error, refetch } = usePayments(page)

const payments = computed(() => data.value?.data || [])
const meta = computed(() => data.value?.meta)

const headers = [
  { title: 'Amount', key: 'amount', sortable: true },
  { title: 'Method', key: 'method', sortable: true },
  { title: 'Status', key: 'status', sortable: true },
  { title: 'Paid At', key: 'paid_at', sortable: true },
  { title: 'Created At', key: 'created_at', sortable: true },
  { title: 'Actions', key: 'actions', sortable: false },
]

const getMethodColor = (method: string) => {
  const colors: Record<string, string> = {
    gcash: 'green',
    card: 'blue',
    maya: 'purple',
  }
  return colors[method.toLowerCase()] || 'grey'
}

const getStatusColor = (status: string) => {
  const colors: Record<string, string> = {
    paid: 'success',
    pending: 'warning',
    failed: 'error',
    expired: 'error',
    cancelled: 'grey',
    refunded: 'info',
  }
  return colors[status.toLowerCase()] || 'grey'
}

const refundDialog = ref(false)
const refundReason = ref('requested_by_customer')
const selectedPayment = ref<Payment | null>(null)
const { mutateAsync: refundPayment, isPending: isRefunding } = useRefundPayment()
const notification = useNotification()

const openRefund = (payment: Payment) => {
  selectedPayment.value = payment
  refundReason.value = 'requested_by_customer'
  refundDialog.value = true
}

const submitRefund = async () => {
  if (!selectedPayment.value) return
  try {
    await refundPayment({
      reference_id: selectedPayment.value.provider_reference_id || selectedPayment.value.uuid,
      reason: refundReason.value || undefined,
    })
    refundDialog.value = false
    notification.showSuccess('Payment refunded successfully.')
  } catch (err: unknown) {
    const response = err as { response?: { data?: { message?: string } } }
    notification.showError(response.response?.data?.message || 'Unable to refund this payment.')
  }
}
</script>
