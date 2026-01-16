<script setup lang="ts">
import type { NavigationMenuItem } from '@nuxt/ui'

const route = useRoute()
const toast = useToast()

const open = ref(false)

const links = [[{
  label: 'Dashboard',
  icon: 'i-lucide-layout-dashboard',
  to: '/',
  onSelect: () => {
    open.value = false
  }
}, {
  label: 'Devices',
  icon: 'i-lucide-monitor',
  to: '/devices',
  onSelect: () => {
    open.value = false
  }
}, {
  label: 'Attendance',
  icon: 'i-lucide-calendar-check',
  to: '/attendance',
  onSelect: () => {
    open.value = false
  }
}, {
  label: 'Master Data',
  icon: 'i-lucide-database',
  defaultOpen: false,
  type: 'trigger',
  children: [{
    label: 'Departments',
    to: '/departments',
    icon: 'i-lucide-building-2',
    onSelect: () => {
      open.value = false
    }
  },
   {
    label: 'Positions',
    to: '/positions',
    icon: 'i-lucide-briefcase',
    onSelect: () => {
      open.value = false
    }
  }, {
    label: 'Employees',
    icon: 'i-lucide-users',
    to: '/employees',
    onSelect: () => {
      open.value = false
    }
  }]
}, {
  label: 'Audit Logs',
  icon: 'i-lucide-file-text',
  to: '/audit-logs',
  onSelect: () => {
    open.value = false
  }
}, {
  label: 'Access Management',
  icon: 'i-lucide-shield-check',
  defaultOpen: false,
  type: 'trigger',
  children: [{
    label: 'Users',
    to: '/users',
    icon: 'i-lucide-user',
    onSelect: () => {
      open.value = false
    }
  }, {
    label: 'Roles',
    to: '/roles',
    icon: 'i-lucide-key',
    onSelect: () => {
      open.value = false
    }
  }]
}]] satisfies NavigationMenuItem[][]

onMounted(async () => {
  const cookie = useCookie('cookie-consent')
  if (cookie.value === 'accepted') {
    return
  }

  toast.add({
    title: 'We use first-party cookies to enhance your experience on our website.',
    duration: 0,
    close: false,
    actions: [{
      label: 'Accept',
      color: 'neutral',
      variant: 'outline',
      onClick: () => {
        cookie.value = 'accepted'
      }
    }, {
      label: 'Opt out',
      color: 'neutral',
      variant: 'ghost'
    }]
  })
})
</script>

<template>
  <UDashboardGroup unit="rem">
    <UDashboardSidebar
      id="default"
      v-model:open="open"
      collapsible
      resizable
      class="bg-elevated/25"
      :ui="{ footer: 'lg:border-t lg:border-default' }"
    >
      <template #header="{ collapsed }">
        <div class="flex items-center gap-3 p-4" :class="{ 'justify-center': collapsed }">
          <div class="flex items-center justify-center w-10 h-10 bg-primary rounded-lg shrink-0">
            <UIcon name="i-lucide-fingerprint" class="w-6 h-6 text-white" />
          </div>
          <div v-if="!collapsed">
            <h1 class="font-bold text-lg">ADMS</h1>
            <p class="text-xs text-muted">Attendance System</p>
          </div>
        </div>
      </template>

      <template #default="{ collapsed }">
        <UNavigationMenu
          :collapsed="collapsed"
          :items="links[0]"
          orientation="vertical"
          tooltip
          popover
        />
      </template>


      <template #footer="{ collapsed }">
        <UserMenu :collapsed="collapsed" />
      </template>
    </UDashboardSidebar>



    <slot />

    <NotificationsSlideover />
  </UDashboardGroup>
</template>
