<script setup lang="ts">
import { useAuthStore } from '~/stores/auth'
import type { DashboardStats } from '~/types/models'

const authStore = useAuthStore()
const api = useApi()
const toast = useToast()

definePageMeta({
  middleware: ['auth']
})

// State
const loading = ref(true)
const stats = ref<DashboardStats>({
  total_devices: 0,
  online_devices: 0,
  total_employees: 0,
  attendance_today: 0
})
const recentAttendance = ref<any[]>([])

// Fetch dashboard data
const fetchDashboardData = async () => {
  loading.value = true
  try {
    stats.value = await api.getDashboardStats()

    // Fetch today's attendance for the activity feed
    const today = new Date().toISOString().split('T')[0]
    recentAttendance.value = await api.getAttendances({
      date_from: today,
      date_to: today,
      per_page: 10
    })
  } catch (error) {
    console.error('Failed to fetch dashboard data:', error)
    // Don't show error toast for initial load, just use defaults
  } finally {
    loading.value = false
  }
}

onMounted(() => {
  fetchDashboardData()
})

// Stats cards config
const statCards = computed(() => [
  {
    title: 'Total Devices',
    value: stats.value.total_devices,
    icon: 'i-lucide-monitor',
    color: 'primary',
    bgColor: 'bg-primary/10',
    textColor: 'text-primary',
    link: '/devices'
  },
  {
    title: 'Online Devices',
    value: stats.value.online_devices,
    icon: 'i-lucide-wifi',
    color: 'success',
    bgColor: 'bg-success/10',
    textColor: 'text-success',
    link: '/devices'
  },
  {
    title: 'Total Employees',
    value: stats.value.total_employees,
    icon: 'i-lucide-users',
    color: 'info',
    bgColor: 'bg-info/10',
    textColor: 'text-info',
    link: '/employees'
  },
  {
    title: 'Attendance Today',
    value: stats.value.attendance_today,
    icon: 'i-lucide-calendar-check',
    color: 'warning',
    bgColor: 'bg-warning/10',
    textColor: 'text-warning',
    link: '/attendance'
  }
])

// Quick actions
const quickActions = [
  {
    label: 'Add Employee',
    icon: 'i-lucide-user-plus',
    color: 'primary',
    to: '/employees'
  },
  {
    label: 'View Attendance',
    icon: 'i-lucide-calendar',
    color: 'info',
    to: '/attendance'
  },
  {
    label: 'Manage Devices',
    icon: 'i-lucide-monitor',
    color: 'success',
    to: '/devices'
  },
  {
    label: 'View Logs',
    icon: 'i-lucide-file-text',
    color: 'warning',
    to: '/audit-logs'
  }
]

// Format time helper
const formatTime = (timestamp?: string) => {
  if (!timestamp) return '-'
  return new Date(timestamp).toLocaleTimeString('id-ID', {
    hour: '2-digit',
    minute: '2-digit'
  })
}

const refreshData = () => {
  fetchDashboardData()
  toast.add({
    title: 'Refreshed',
    description: 'Dashboard data updated',
    color: 'success'
  })
}
</script>

<template>
  <UDashboardPanel id="dashboard">
    <template #header>
      <UDashboardNavbar title="Dashboard">
        <template #leading>
          <UDashboardSidebarCollapse />
        </template>

        <template #right>
          <UButton
            icon="i-lucide-refresh-cw"
            color="neutral"
            variant="ghost"
            :loading="loading"
            @click="refreshData"
          />
        </template>
      </UDashboardNavbar>
    </template>

    <template #body>
      <!-- Welcome Section -->
      <div class="mb-6">
        <h2 class="text-2xl font-bold mb-1">
          Welcome back{{ authStore.user?.name ? `, ${authStore.user.name}` : '' }}! 👋
        </h2>
        <p class="text-muted">
          Here's what's happening with your attendance system today.
        </p>
      </div>

      <!-- Stats Grid -->
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <NuxtLink
          v-for="stat in statCards"
          :key="stat.title"
          :to="stat.link"
          class="block"
        >
          <UCard
            :ui="{ body: 'p-4' }"
            class="hover:shadow-lg transition-shadow cursor-pointer group"
          >
            <div class="flex items-center justify-between">
              <div>
                <p class="text-sm text-muted mb-1">{{ stat.title }}</p>
                <p class="text-3xl font-bold" :class="stat.textColor">
                  {{ loading ? '--' : stat.value }}
                </p>
              </div>
              <div :class="[stat.bgColor, 'p-3 rounded-xl group-hover:scale-110 transition-transform']">
                <UIcon :name="stat.icon" :class="[stat.textColor, 'w-6 h-6']" />
              </div>
            </div>
          </UCard>
        </NuxtLink>
      </div>

      <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Quick Actions -->
        <div class="lg:col-span-1">
          <UCard>
            <template #header>
              <h3 class="font-semibold flex items-center gap-2">
                <UIcon name="i-lucide-zap" class="w-5 h-5 text-warning" />
                Quick Actions
              </h3>
            </template>

            <div class="space-y-2">
              <NuxtLink
                v-for="action in quickActions"
                :key="action.label"
                :to="action.to"
                class="flex items-center gap-3 p-3 rounded-lg hover:bg-elevated transition-colors group"
              >
                <div class="p-2 rounded-lg bg-default group-hover:bg-primary/10 transition-colors">
                  <UIcon :name="action.icon" class="w-5 h-5 text-muted group-hover:text-primary" />
                </div>
                <span class="font-medium group-hover:text-primary transition-colors">
                  {{ action.label }}
                </span>
                <UIcon name="i-lucide-chevron-right" class="w-4 h-4 text-muted ml-auto" />
              </NuxtLink>
            </div>
          </UCard>
        </div>

        <!-- Recent Activity -->
        <div class="lg:col-span-2">
          <UCard>
            <template #header>
              <div class="flex items-center justify-between">
                <h3 class="font-semibold flex items-center gap-2">
                  <UIcon name="i-lucide-activity" class="w-5 h-5 text-success" />
                  Today's Activity
                </h3>
                <NuxtLink to="/attendance">
                  <UButton
                    label="View All"
                    color="neutral"
                    variant="ghost"
                    size="xs"
                    trailing-icon="i-lucide-arrow-right"
                  />
                </NuxtLink>
              </div>
            </template>

            <div v-if="loading" class="space-y-3">
              <div v-for="i in 5" :key="i" class="flex items-center gap-3 animate-pulse">
                <div class="w-10 h-10 bg-elevated rounded-full"></div>
                <div class="flex-1">
                  <div class="h-4 bg-elevated rounded w-1/3 mb-2"></div>
                  <div class="h-3 bg-elevated rounded w-1/4"></div>
                </div>
                <div class="h-4 bg-elevated rounded w-16"></div>
              </div>
            </div>

            <div v-else-if="recentAttendance.length === 0" class="text-center py-8">
              <UIcon name="i-lucide-calendar-x" class="w-12 h-12 text-muted mx-auto mb-3" />
              <p class="text-muted">No attendance records today yet</p>
            </div>

            <div v-else class="space-y-3">
              <div
                v-for="att in recentAttendance"
                :key="att.id"
                class="flex items-center gap-3 p-2 rounded-lg hover:bg-elevated transition-colors"
              >
                <UAvatar
                  :src="att.employee?.photo_path ? `/storage/${att.employee.photo_path}` : undefined"
                  :text="att.employee?.first_name?.[0]?.toUpperCase() || '?'"
                  size="sm"
                />
                <div class="flex-1 min-w-0">
                  <p class="font-medium truncate">
                    {{ att.employee?.first_name }} {{ att.employee?.last_name || '' }}
                  </p>
                  <p class="text-xs text-muted font-mono">{{ att.employee?.nik }}</p>
                </div>
                <UBadge
                  :color="att.status === 'check_in' ? 'success' : 'info'"
                  variant="subtle"
                  size="xs"
                >
                  {{ att.status === 'check_in' ? 'In' : 'Out' }}
                </UBadge>
                <span class="text-sm text-muted font-mono">
                  {{ formatTime(att.timestamp) }}
                </span>
              </div>
            </div>
          </UCard>
        </div>
      </div>

      <!-- System Status -->
      <div class="mt-6">
        <UCard>
          <template #header>
            <h3 class="font-semibold flex items-center gap-2">
              <UIcon name="i-lucide-server" class="w-5 h-5 text-info" />
              System Status
            </h3>
          </template>

          <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="flex items-center gap-3 p-3 bg-success/5 rounded-lg border border-success/20">
              <div class="w-3 h-3 bg-success rounded-full animate-pulse"></div>
              <div>
                <p class="font-medium">API Server</p>
                <p class="text-xs text-muted">Running</p>
              </div>
            </div>

            <div class="flex items-center gap-3 p-3 bg-success/5 rounded-lg border border-success/20">
              <div class="w-3 h-3 bg-success rounded-full animate-pulse"></div>
              <div>
                <p class="font-medium">Database</p>
                <p class="text-xs text-muted">Connected</p>
              </div>
            </div>

            <div class="flex items-center gap-3 p-3 bg-success/5 rounded-lg border border-success/20">
              <div class="w-3 h-3 bg-success rounded-full animate-pulse"></div>
              <div>
                <p class="font-medium">ADMS Protocol</p>
                <p class="text-xs text-muted">Active</p>
              </div>
            </div>
          </div>
        </UCard>
      </div>
    </template>
  </UDashboardPanel>
</template>
