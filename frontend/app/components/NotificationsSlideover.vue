<script setup lang="ts">
import { formatTimeAgo } from '@vueuse/core'

const { isNotificationsSlideoverOpen } = useDashboard()

// For now, use empty notifications since we don't have backend notification system yet
const notifications = ref<{
  id: number
  title: string
  body: string
  date: string
  unread: boolean
  type: 'info' | 'success' | 'warning' | 'error'
}[]>([])

const getTypeIcon = (type: string) => {
  switch (type) {
    case 'success': return 'i-lucide-check-circle'
    case 'warning': return 'i-lucide-alert-triangle'
    case 'error': return 'i-lucide-x-circle'
    default: return 'i-lucide-info'
  }
}

const getTypeColor = (type: string) => {
  switch (type) {
    case 'success': return 'text-success'
    case 'warning': return 'text-warning'
    case 'error': return 'text-error'
    default: return 'text-info'
  }
}
</script>

<template>
  <USlideover
    v-model:open="isNotificationsSlideoverOpen"
    title="Notifications"
  >
    <template #body>
      <!-- Empty state -->
      <div v-if="notifications.length === 0" class="flex flex-col items-center justify-center py-12 text-center">
        <div class="p-4 bg-muted/10 rounded-full mb-4">
          <UIcon name="i-lucide-bell-off" class="w-8 h-8 text-muted" />
        </div>
        <p class="font-medium text-highlighted">No notifications</p>
        <p class="text-sm text-muted mt-1">You're all caught up!</p>
      </div>

      <!-- Notification list -->
      <div
        v-for="notification in notifications"
        :key="notification.id"
        class="px-3 py-3 rounded-lg hover:bg-elevated/50 flex items-start gap-3 relative -mx-3 first:-mt-3 last:-mb-3 cursor-pointer"
        :class="{ 'bg-primary/5': notification.unread }"
      >
        <div :class="['p-2 rounded-lg', notification.unread ? 'bg-primary/10' : 'bg-muted/10']">
          <UIcon
            :name="getTypeIcon(notification.type)"
            :class="['w-5 h-5', getTypeColor(notification.type)]"
          />
        </div>

        <div class="flex-1 min-w-0">
          <div class="flex items-start justify-between gap-2">
            <p class="font-medium text-highlighted text-sm">{{ notification.title }}</p>
            <time
              :datetime="notification.date"
              class="text-muted text-xs whitespace-nowrap"
              v-text="formatTimeAgo(new Date(notification.date))"
            />
          </div>
          <p class="text-dimmed text-sm mt-0.5 line-clamp-2">
            {{ notification.body }}
          </p>
        </div>

        <!-- Unread indicator -->
        <span
          v-if="notification.unread"
          class="absolute top-3 right-3 w-2 h-2 rounded-full bg-primary"
        />
      </div>
    </template>

    <template #footer>
      <div class="flex justify-between items-center">
        <UButton
          v-if="notifications.length > 0"
          label="Mark all as read"
          variant="ghost"
          color="neutral"
          size="sm"
        />
        <UButton
          v-if="notifications.length > 0"
          label="Clear all"
          variant="ghost"
          color="neutral"
          size="sm"
        />
      </div>
    </template>
  </USlideover>
</template>
