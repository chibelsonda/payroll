<template>
  <v-container fluid class="owner-dashboard pa-0">
    <section class="dashboard-hero mb-7">
      <div>
        <div class="eyebrow">{{ formattedDate }}</div>
        <h1 class="dashboard-title">Good morning, {{ auth.user?.first_name || 'there' }}.</h1>
        <p class="dashboard-subtitle">
          Here’s the latest pulse of {{ companyStore.activeCompany?.name || 'your company' }}.
        </p>
      </div>
      <v-btn
        to="/owner/employees"
        color="primary"
        size="large"
        rounded="lg"
        prepend-icon="mdi-account-plus-outline"
      >
        Add employee
      </v-btn>
    </section>

    <section class="metric-grid mb-7">
      <v-card
        v-for="metric in metrics"
        :key="metric.label"
        class="metric-card"
        rounded="lg"
        :to="metric.to"
      >
        <v-card-text class="pa-5">
          <div class="d-flex align-start justify-space-between">
            <div>
              <div class="metric-label">{{ metric.label }}</div>
              <div class="metric-value">{{ metric.value }}</div>
            </div>
            <div class="metric-icon" :class="`metric-icon--${metric.color}`">
              <v-icon size="22">{{ metric.icon }}</v-icon>
            </div>
          </div>
          <div class="metric-caption">
            <v-icon size="14" class="me-1">mdi-chevron-right</v-icon>
            {{ metric.caption }}
          </div>
        </v-card-text>
      </v-card>
    </section>

    <v-row>
      <v-col cols="12" lg="8">
        <v-card rounded="lg" class="quick-actions-card h-100">
          <v-card-item class="px-6 pt-5">
            <template #prepend>
              <div class="section-icon">
                <v-icon size="20">mdi-lightning-bolt-outline</v-icon>
              </div>
            </template>
            <v-card-title class="px-0">Quick actions</v-card-title>
            <v-card-subtitle class="px-0">Keep your people operations moving.</v-card-subtitle>
          </v-card-item>

          <v-card-text class="px-6 pb-6">
            <div class="quick-action-grid">
              <v-btn
                v-for="action in quickActions"
                :key="action.label"
                :to="action.to"
                variant="tonal"
                color="primary"
                class="quick-action"
                height="76"
                rounded="lg"
              >
                <span class="quick-action-icon"><v-icon>{{ action.icon }}</v-icon></span>
                <span class="quick-action-copy">
                  <strong>{{ action.label }}</strong>
                  <small>{{ action.description }}</small>
                </span>
                <v-icon size="18" class="ms-auto">mdi-chevron-right</v-icon>
              </v-btn>
            </div>
          </v-card-text>
        </v-card>
      </v-col>

      <v-col cols="12" lg="4">
        <v-card rounded="lg" class="h-100 onboarding-card">
          <v-card-text class="pa-6">
            <div class="health-badge mb-5" aria-hidden="true">
              <v-icon size="24" color="white">mdi-shield-check-outline</v-icon>
            </div>
            <div class="text-overline text-primary font-weight-bold">Workspace health</div>
            <h2 class="text-h6 font-weight-bold mt-1 mb-2">Your workspace is ready</h2>
            <p class="text-body-2 text-medium-emphasis mb-5">
              Payroll, attendance, leave, and billing are connected for your active company.
            </p>
            <div class="health-row">
              <span><v-icon size="16" color="success" class="me-2">mdi-check-circle</v-icon>Company profile</span>
              <span class="health-status">Ready</span>
            </div>
            <div class="health-row">
              <span><v-icon size="16" color="success" class="me-2">mdi-check-circle</v-icon>Payroll setup</span>
              <span class="health-status">Ready</span>
            </div>
            <div class="health-row">
              <span><v-icon size="16" color="success" class="me-2">mdi-check-circle</v-icon>Attendance rules</span>
              <span class="health-status">Ready</span>
            </div>
          </v-card-text>
        </v-card>
      </v-col>
    </v-row>
  </v-container>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { useAuthStore } from '@/stores/auth'
import { useCompanyStore } from '@/stores/company'
import { useEmployees } from '@/features/employee/composables/useEmployees'
import { usePayrollRuns } from '@/features/payroll/composables/usePayroll'
import { useLeaveRequests } from '@/features/leave/composables/useLeaveRequests'
import { useAttendances } from '@/features/attendance/composables/useAttendance'

const auth = useAuthStore()
const companyStore = useCompanyStore()
const { data: employees } = useEmployees()
const { data: payrollRuns } = usePayrollRuns()
const { data: leaveRequests } = useLeaveRequests()
const { data: attendances } = useAttendances()

const formattedDate = new Intl.DateTimeFormat('en-PH', {
  weekday: 'long',
  month: 'long',
  day: 'numeric',
  year: 'numeric',
}).format(new Date())

const metrics = computed(() => [
  {
    label: 'Total employees',
    value: employees.value?.meta.total ?? employees.value?.data.length ?? 0,
    caption: 'Active people in your workspace',
    icon: 'mdi-account-group-outline',
    color: 'blue',
    to: '/owner/employees',
  },
  {
    label: 'Payroll runs',
    value: payrollRuns.value?.meta.total ?? payrollRuns.value?.data.length ?? 0,
    caption: 'Runs available for review',
    icon: 'mdi-cash-multiple',
    color: 'green',
    to: '/owner/payroll',
  },
  {
    label: 'Leave requests',
    value: leaveRequests.value?.meta.total ?? leaveRequests.value?.data.length ?? 0,
    caption: 'Requests waiting in the queue',
    icon: 'mdi-calendar-blank-outline',
    color: 'orange',
    to: '/owner/leave-requests',
  },
  {
    label: 'Attendance records',
    value: attendances.value?.meta.total ?? attendances.value?.data.length ?? 0,
    caption: 'Recent daily records',
    icon: 'mdi-clock-check-outline',
    color: 'purple',
    to: '/owner/attendance',
  },
])

const quickActions = [
  { label: 'Manage employees', description: 'People and profiles', icon: 'mdi-account-group-outline', to: '/owner/employees' },
  { label: 'Run payroll', description: 'Create a payroll run', icon: 'mdi-cash-multiple', to: '/owner/payroll' },
  { label: 'Review attendance', description: 'Check today’s records', icon: 'mdi-calendar-clock-outline', to: '/owner/attendance' },
  { label: 'Invite your team', description: 'Add a new teammate', icon: 'mdi-email-plus-outline', to: '/owner/invitations' },
]
</script>

<style scoped>
.dashboard-hero {
  display: flex;
  align-items: flex-end;
  justify-content: space-between;
  gap: 24px;
}

.eyebrow {
  color: #7b8798;
  font-size: 0.76rem;
  font-weight: 700;
  letter-spacing: 0.08em;
  text-transform: uppercase;
}

.dashboard-title {
  margin: 8px 0 5px;
  color: #152238;
  font-size: clamp(1.65rem, 2.5vw, 2.25rem);
  font-weight: 800;
  letter-spacing: -0.04em;
  line-height: 1.12;
}

.dashboard-subtitle {
  margin: 0;
  color: #6d7b8d;
  font-size: 0.98rem;
}

.metric-grid {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 16px;
}

.metric-card {
  color: inherit !important;
  text-decoration: none;
  transition: transform 160ms ease, box-shadow 160ms ease;
}

.metric-card:hover {
  transform: translateY(-2px);
  box-shadow: 0 14px 28px rgba(29, 45, 66, 0.1) !important;
}

.metric-label {
  color: #718096;
  font-size: 0.78rem;
  font-weight: 700;
  letter-spacing: 0.02em;
}

.metric-value {
  margin-top: 8px;
  color: #152238;
  font-size: 2rem;
  font-weight: 800;
  letter-spacing: -0.04em;
}

.metric-icon,
.section-icon {
  display: grid;
  width: 42px;
  height: 42px;
  place-items: center;
  border-radius: 12px;
}

.metric-icon--blue { color: #1976d2; background: #eaf3ff; }
.metric-icon--green { color: #249a63; background: #eaf8f1; }
.metric-icon--orange { color: #d98219; background: #fff3df; }
.metric-icon--purple { color: #7b51b6; background: #f2eafd; }

.metric-caption {
  display: flex;
  align-items: center;
  margin-top: 18px;
  color: #8390a1;
  font-size: 0.73rem;
}

.section-icon {
  color: #1769aa;
  background: #eaf3ff;
}

.health-badge {
  display: grid;
  width: 44px;
  height: 44px;
  place-items: center;
  color: #fff;
  background: linear-gradient(135deg, #1976d2, #249a63);
  border-radius: 14px;
  box-shadow: 0 8px 18px rgba(25, 118, 210, 0.2);
}

.quick-action-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 12px;
}

.quick-action {
  justify-content: flex-start;
  padding: 0 14px !important;
  color: #1e2d42 !important;
  text-align: left;
}

.quick-action-icon {
  display: grid;
  width: 34px;
  height: 34px;
  margin-right: 11px;
  place-items: center;
  color: #1769aa;
  background: rgba(255, 255, 255, 0.85);
  border-radius: 10px;
}

.quick-action-copy {
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  gap: 2px;
  line-height: 1.2;
}

.quick-action-copy strong { font-size: 0.84rem; }
.quick-action-copy small { color: #728096; font-size: 0.7rem; font-weight: 500; }

.health-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 13px 0;
  border-top: 1px solid #edf0f4;
  color: #46556a;
  font-size: 0.8rem;
  font-weight: 600;
}

.health-status {
  color: #249a63;
  font-size: 0.72rem;
  font-weight: 700;
}

@media (max-width: 1100px) {
  .metric-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}

@media (max-width: 600px) {
  .dashboard-hero { align-items: flex-start; flex-direction: column; }
  .metric-grid, .quick-action-grid { grid-template-columns: 1fr; }
}
</style>
