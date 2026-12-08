<template>
  <v-container class="auth-page fill-height" fluid>
    <v-row align="center" justify="center">
      <v-col cols="12" sm="8" md="4">
        <v-card class="auth-card">
          <div class="auth-brand px-8 pt-8">
            <div class="brand-mark"><v-icon size="22">mdi-chart-box-outline</v-icon></div>
            <div>
              <div class="brand-name">PeopleOps</div>
              <div class="brand-caption">HR & Payroll</div>
            </div>
          </div>
          <v-card-title class="px-8 pt-6">{{ title }}</v-card-title>
          <v-card-text>
            <v-alert v-if="error" type="error" class="mb-4" closable @click:close="$emit('clear-error')">
              {{ error }}
            </v-alert>
            <slot />
          </v-card-text>
          <v-card-actions v-if="$slots.footer">
            <slot name="footer" />
          </v-card-actions>
        </v-card>
      </v-col>
    </v-row>
  </v-container>
</template>

<script setup lang="ts">
defineProps<{
  title: string
  error?: string | null
}>()

defineEmits<{
  'clear-error': []
}>()
</script>
