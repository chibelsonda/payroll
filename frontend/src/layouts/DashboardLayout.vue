<template>
  <v-app>
    <v-navigation-drawer v-model="drawer" app class="sidebar" width="264">
      <div class="sidebar-brand px-4 py-4">
        <div class="brand-mark">
          <v-icon size="22">mdi-chart-box-outline</v-icon>
        </div>
        <div class="brand-copy">
          <div class="brand-name">PeopleOps</div>
          <div class="brand-caption">HR & Payroll</div>
        </div>
      </div>

      <v-divider></v-divider>

      <v-list class="pa-3" nav>

        <template v-if="safeMenuItems.length">
          <template v-for="item in safeMenuItems" :key="item.to || item.title">
          <!-- Regular menu item -->
          <v-list-item
            v-if="!item.children && item.to"
            :to="item.to"
            :prepend-icon="item.icon"
            :active="isActiveRoute(item.to)"
            class="sidebar-item mb-1"
          >
            <v-list-item-title class="text-body-2">
              {{ item.title }}
            </v-list-item-title>
          </v-list-item>

          <!-- Menu item with dropdown -->
          <v-list-group
            v-else-if="item.children && item.children.length"
            :value="getGroupValue(item)"
            v-model:opened="openGroups"
            class="sidebar-item mb-1"
          >
            <template #activator="{ props }">
              <v-list-item
                v-bind="props"
                :prepend-icon="item.icon"
                class="sidebar-item"
              >
                <v-list-item-title class="text-body-2">
                  {{ item.title }}
                </v-list-item-title>
              </v-list-item>
            </template>

            <v-list-item
              v-for="child in item.children"
              :key="child.to || child.title"
              :to="child.to"
              :active="child.to ? isActiveRoute(child.to) : false"
              class="sidebar-subitem ms-4"
            >
              <v-list-item-title class="text-body-2">
                {{ child.title }}
              </v-list-item-title>
            </v-list-item>
          </v-list-group>
          </template>
        </template>
        <template v-else>
          <v-list-item>
            <v-list-item-title class="text-body-2 text-medium-emphasis">
              No menu items
            </v-list-item-title>
          </v-list-item>
        </template>
      </v-list>
    </v-navigation-drawer>

    <!-- APP BAR -->
    <v-app-bar app elevation="0" class="app-bar px-2 px-md-4">
      <v-app-bar-nav-icon @click="drawer = !drawer" />

      <div class="app-bar-context d-none d-md-flex">
        <span class="context-eyebrow">Workspace</span>
        <span class="context-title">{{ props.title }}</span>
      </div>

      <div class="app-bar-search-wrapper mx-4">
        <v-icon class="search-icon">mdi-magnify</v-icon>
        <input
          v-model="searchQuery"
          type="text"
          placeholder="Search employees, payroll..."
          aria-label="Search"
          class="app-bar-search-input"
        />
        <v-icon
          v-if="searchQuery"
          class="clear-icon"
          @click="searchQuery = ''"
        >
          mdi-close
        </v-icon>
      </div>

      <v-spacer />

      <CompanySwitcher class="me-3" />

      <!-- USER MENU -->
      <v-menu>
        <template #activator="{ props }">
          <div v-bind="props" class="d-flex align-center me-4 cursor-pointer">
            <v-avatar size="36" color="primary" class="me-2 user-avatar">
              <v-img
                v-if="auth.user?.avatar_url"
                :src="auth.user.avatar_url"
                cover
              />
              <span v-else class="text-white text-caption font-weight-bold">
                {{ getUserInitials() }}
              </span>
            </v-avatar>

            <div class="d-none d-sm-flex flex-column">
              <span class="text-caption font-weight-medium">
                {{ getUserFullName() }}
              </span>
              <span class="text-caption text-medium-emphasis">
                {{ getRoleLabel() }}
              </span>
            </div>

            <v-icon size="16" class="ms-2 d-none d-sm-inline">
              mdi-chevron-down
            </v-icon>
          </div>
        </template>

        <v-list density="compact">
          <v-list-item>
            <v-list-item-title class="text-body-2 font-weight-medium">
              {{ getUserFullName() }}
            </v-list-item-title>
            <v-list-item-subtitle class="text-caption">
              {{ auth.user?.email }}
            </v-list-item-subtitle>
          </v-list-item>

          <v-divider class="my-2" />

          <v-list-item
            prepend-icon="mdi-logout"
            title="Logout"
            @click="handleLogout"
            :disabled="auth.isLogoutLoading"
          >
            <template #append v-if="auth.isLogoutLoading">
              <v-progress-circular indeterminate size="16" width="2" />
            </template>
          </v-list-item>
        </v-list>
      </v-menu>
    </v-app-bar>

    <v-main class="app-main">
      <v-container fluid class="pa-0">
        <div class="main-shell">
          <router-view />
        </div>
      </v-container>
    </v-main>
  </v-app>
</template>

<script setup lang="ts">
import { ref, watch, computed } from 'vue'
import { useAuthStore } from '@/stores/auth'
import { useRouter, useRoute } from 'vue-router'
import { useNotification } from '@/composables'
import CompanySwitcher from '@/shared/components/common/CompanySwitcher.vue'

interface MenuItem {
  title: string
  to?: string
  icon?: string
  children?: MenuItem[]
}

interface Props {
  title: string
  menuItems: MenuItem[]
}

const props = defineProps<Props>()

const auth = useAuthStore()
const router = useRouter()
const route = useRoute()
const notification = useNotification()

const drawer = ref(true)
const searchQuery = ref('')

/**
 * IMPORTANT:
 * Vuetify expects an ARRAY for v-model:opened
 */
const openGroups = ref<string[]>([])

const isActiveRoute = (path: string): boolean => {
  return route.path === path
}

const isGroupActive = (item: MenuItem): boolean => {
  if (!item.children) return false
  return item.children.some(
    child => child.to && isActiveRoute(child.to)
  )
}

const getGroupValue = (item: MenuItem): string => item.title

const safeMenuItems = computed<MenuItem[]>(() => {
  if (!props.menuItems || !Array.isArray(props.menuItems)) return []
  return props.menuItems.filter(Boolean)
})

/**
 * Auto-open group if one of its children is active
 */
watch(
  () => route.path,
  () => {
    props.menuItems.forEach(item => {
      if (item.children && isGroupActive(item)) {
        const id = getGroupValue(item)
        if (!openGroups.value.includes(id)) {
          openGroups.value.push(id)
        }
      }
    })
  },
  { immediate: true }
)

const getUserInitials = (): string => {
  const user = auth.user
  if (!user) return '??'
  return `${user.first_name?.[0] ?? ''}${user.last_name?.[0] ?? ''}`.toUpperCase()
}

const getUserFullName = (): string => {
  const user = auth.user
  if (!user) return 'Guest'
  return user.first_name && user.last_name
    ? `${user.first_name} ${user.last_name}`
    : user.email
}

const getRoleLabel = (): string => {
  const labels: Record<string, string> = {
    owner: 'Company owner',
    admin: 'Administrator',
    hr: 'HR manager',
    payroll: 'Payroll specialist',
    employee: 'Employee',
  }
  return labels[auth.user?.role ?? ''] ?? 'Team member'
}

const handleLogout = async () => {
  try {
    await auth.logout()
    router.replace('/login')
    notification.showSuccess('Logged out successfully')
  } catch {
    notification.showError('Failed to logout.')
    router.replace('/login')
  }
}
</script>
<style scoped>
.sidebar :deep(.v-list-item) {
  min-height: 40px;
}

.sidebar {
  border-right: 1px solid #e5eaf1 !important;
  background: #ffffff !important;
}

.sidebar-brand {
  display: flex;
  align-items: center;
  gap: 12px;
  min-height: 76px;
}

.brand-mark {
  display: grid;
  width: 38px;
  height: 38px;
  place-items: center;
  color: #ffffff;
  background: linear-gradient(135deg, #1769aa, #2f89d5);
  border-radius: 12px;
  box-shadow: 0 8px 18px rgba(23, 105, 170, 0.22);
}

.brand-name {
  color: #152238;
  font-size: 1rem;
  font-weight: 800;
  letter-spacing: -0.02em;
}

.brand-caption {
  margin-top: 1px;
  color: #7b8798;
  font-size: 0.72rem;
  font-weight: 600;
  letter-spacing: 0.08em;
  text-transform: uppercase;
}

.sidebar-item :deep(.v-list-item-title) {
  font-size: 0.875rem;
  font-weight: 500;
}

.sidebar-item :deep(.v-list-item__prepend) {
  margin-inline-end: -20px !important;
}

.sidebar-item :deep(.v-icon) {
  font-size: 20px;
}

.sidebar-item.v-list-item--active {
  background: linear-gradient(90deg, rgba(25, 118, 210, 0.15), rgba(25, 118, 210, 0.06));
  color: #1769aa;
  border-radius: 10px !important;
}

.sidebar-item.v-list-item--active :deep(.v-list-item-title) {
  color: rgb(25, 118, 210);
  font-weight: 600;
}

.sidebar-item:hover {
  background-color: #f4f7fb;
  border-radius: 10px !important;
}

.sidebar-subitem {
  min-height: 36px !important;
  border-radius: 4px !important;
  margin-left: -10px !important;
  padding-left: 0 !important;
}

.sidebar-subitem.v-list-item--active {
  background-color: rgba(25, 118, 210, 0.1);
  color: #1769aa;
  border-radius: 8px !important;
}

.sidebar-subitem.v-list-item--active :deep(.v-list-item-title) {
  color: rgb(25, 118, 210);
  font-weight: 600;
}

.sidebar-subitem:hover {
  background-color: #f4f7fb;
}

.sidebar :deep(.v-list-group__items) {
  padding-left: 0 !important;
}

/* App Bar Enhancements */
.app-bar {
  background: rgba(255, 255, 255, 0.94) !important;
  border-bottom: 1px solid #e5eaf1;
  box-shadow: 0 4px 18px rgba(23, 34, 56, 0.05) !important;
  backdrop-filter: blur(12px);
  height: 60px !important;
  min-height: 60px !important;
}

.app-bar :deep(.v-icon) {
  color: #526176 !important;
}

.app-bar :deep(.v-toolbar__content) {
  height: 60px !important;
  min-height: 60px !important;
}

.app-bar-context {
  flex-direction: column;
  min-width: 148px;
  line-height: 1.1;
}

.context-eyebrow {
  color: #8a96a8;
  font-size: 0.68rem;
  font-weight: 700;
  letter-spacing: 0.08em;
  text-transform: uppercase;
}

.context-title {
  margin-top: 4px;
  color: #1e2d42;
  font-size: 0.88rem;
  font-weight: 700;
}

.user-avatar {
  box-shadow: 0 0 0 3px #edf4fb;
}

.app-bar :deep(.v-toolbar-title) {
  font-weight: 600;
  letter-spacing: 0.5px;
  color: rgba(0, 0, 0, 0.87) !important;
}

/* Search Box Styling */
.app-bar-search-wrapper {
  position: relative;
  display: flex;
  align-items: center;
  max-width: 350px;
  min-width: 280px;
  background-color: #f7f9fc;
  border: 1px solid #e2e8f0;
  border-radius: 10px;
  padding: 7px 13px;
  transition: border-color 0.2s ease;
  box-sizing: border-box;
}

.app-bar-search-wrapper:hover {
  border-color: rgba(0, 0, 0, 0.24);
}

.app-bar-search-wrapper:focus-within {
  border-color: rgb(25, 118, 210);
  background: #ffffff;
  box-shadow: 0 0 0 3px rgba(25, 118, 210, 0.1);
}

.search-icon {
  color: rgba(0, 0, 0, 0.6) !important;
  margin-right: 8px;
  font-size: 20px;
}

.app-bar-search-input {
  flex: 1;
  background: transparent;
  border: none;
  outline: none;
  color: rgba(0, 0, 0, 0.87);
  font-size: 0.9rem;
  padding: 0;
}

.app-bar-search-input::placeholder {
  color: rgba(0, 0, 0, 0.38);
}

.clear-icon {
  color: rgba(0, 0, 0, 0.54) !important;
  margin-left: 8px;
  cursor: pointer;
  font-size: 18px;
}

.clear-icon:hover {
  color: rgba(0, 0, 0, 0.87) !important;
}

.app-main {
  background: #f5f7fb;
}

.main-shell {
  min-height: calc(100vh - 60px);
  padding: 28px 30px 40px;
}

@media (max-width: 960px) {
  .main-shell {
    padding: 20px 18px 32px;
  }
}

/* Hide search on very small screens */
@media (max-width: 600px) {
  .app-bar-search-wrapper {
    display: none;
  }
}

</style>
