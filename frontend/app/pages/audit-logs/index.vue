<script setup lang="ts">
import type { TableColumn } from '@nuxt/ui'
import type { AuditLog } from '~/types/models'
import { getPaginationRowModel } from '@tanstack/table-core'

const UBadge = resolveComponent('UBadge')

const toast = useToast()
const api = useApi()
const table = useTemplateRef('table')

definePageMeta({ middleware: ['auth'] })

// State
const loading = ref(true)
const logs = ref<AuditLog[]>([])

// Filters
const moduleFilter = ref('all')
const dateFrom = ref('')
const dateTo = ref('')

// Set default dates
onMounted(() => {
  const today = new Date()
  const weekAgo = new Date(today)
  weekAgo.setDate(weekAgo.getDate() - 7)
  
  dateFrom.value = weekAgo.toISOString().split('T')[0]
  dateTo.value = today.toISOString().split('T')[0]
  
  fetchLogs()
})

// Fetch data
const fetchLogs = async () => {
  loading.value = true
  try {
    logs.value = await api.getAuditLogs({
      module: moduleFilter.value === 'all' ? undefined : moduleFilter.value,
      date_from: dateFrom.value,
      date_to: dateTo.value
    })
  } catch (error) {
    console.error('Failed to fetch audit logs:', error)
    toast.add({
      title: 'Error',
      description: 'Failed to fetch audit logs',
      color: 'error'
    })
  } finally {
    loading.value = false
  }
}

// Watch filters
watch([moduleFilter, dateFrom, dateTo], () => {
  fetchLogs()
})

// Module options
const moduleOptions = [
  { label: 'All Modules', value: 'all' },
  { label: 'Device Operation', value: 'DEVICE_OPLOG' },
  { label: 'Authentication', value: 'AUTH' },
  { label: 'Employee', value: 'EMPLOYEE' },
  { label: 'Attendance', value: 'ATTENDANCE' },
  { label: 'System', value: 'SYSTEM' }
]

const getModuleColor = (module?: string) => {
  switch (module) {
    case 'DEVICE_OPLOG': return 'info'
    case 'AUTH': return 'warning'
    case 'EMPLOYEE': return 'success'
    case 'ATTENDANCE': return 'primary'
    case 'SYSTEM': return 'neutral'
    default: return 'neutral'
  }
}

const getEventTypeIcon = (eventType?: string) => {
  switch (eventType?.toUpperCase()) {
    case 'CREATE':
    case 'INSERT':
    case 'ADD': return 'i-lucide-plus-circle'
    case 'UPDATE':
    case 'EDIT':
    case 'MODIFY': return 'i-lucide-edit'
    case 'DELETE':
    case 'REMOVE': return 'i-lucide-trash-2'
    case 'LOGIN':
    case 'LOGOUT': return 'i-lucide-log-in'
    case 'SYNC':
    case 'UPLOAD': return 'i-lucide-upload-cloud'
    default: return 'i-lucide-activity'
  }
}

// Table columns
const columns: TableColumn<AuditLog>[] = [
  {
    accessorKey: 'event_time',
    header: 'Time',
    cell: ({ row }) => {
      if (!row.original.event_time) return '-'
      const date = new Date(row.original.event_time)
      return h('div', {}, [
        h('p', { class: 'font-medium text-sm' }, date.toLocaleDateString('id-ID')),
        h('p', { class: 'text-xs text-muted' }, date.toLocaleTimeString('id-ID'))
      ])
    }
  },
  {
    accessorKey: 'module',
    header: 'Module',
    cell: ({ row }) => {
      return h(UBadge, {
        variant: 'subtle',
        color: getModuleColor(row.original.module)
      }, () => row.original.module || 'Unknown')
    }
  },
  {
    accessorKey: 'event_type',
    header: 'Event',
    cell: ({ row }) => {
      return h('div', { class: 'flex items-center gap-2' }, [
        h('UIcon', {
          name: getEventTypeIcon(row.original.event_type),
          class: 'w-4 h-4 text-muted'
        }),
        h('span', { class: 'capitalize' }, row.original.event_type || '-')
      ])
    }
  },
  {
    accessorKey: 'description',
    header: 'Description',
    cell: ({ row }) => {
      const desc = row.original.description
      if (!desc) return h('span', { class: 'text-muted' }, '-')
      
      const truncated = desc.length > 60 ? desc.slice(0, 60) + '...' : desc
      return h('span', { class: 'text-sm', title: desc }, truncated)
    }
  },
  {
    id: 'source',
    header: 'Source',
    cell: ({ row }) => {
      if (row.original.is_from_device) {
        return h('div', { class: 'flex items-center gap-2' }, [
          h('UIcon', { name: 'i-lucide-monitor', class: 'w-4 h-4 text-info' }),
          h('span', { class: 'text-sm font-mono' }, row.original.device_sn || 'Device')
        ])
      }
      return h('div', { class: 'flex items-center gap-2' }, [
        h('UIcon', { name: 'i-lucide-globe', class: 'w-4 h-4 text-muted' }),
        h('span', { class: 'text-sm' }, 'Web')
      ])
    }
  },
  {
    accessorKey: 'ip_address',
    header: 'IP Address',
    cell: ({ row }) => h('span', { class: 'font-mono text-sm text-muted' }, row.original.ip_address || '-')
  }
]

// Pagination
const pagination = ref({
  pageIndex: 0,
  pageSize: 25
})

// Refresh
const handleRefresh = () => {
  fetchLogs()
}
</script>

<template>
  <UDashboardPanel id="audit-logs">
    <template #header>
      <UDashboardNavbar title="Audit Logs">
        <template #leading>
          <UDashboardSidebarCollapse />
        </template>

        <template #right>
          <UButton
            icon="i-lucide-refresh-cw"
            color="neutral"
            variant="outline"
            @click="handleRefresh"
          />
        </template>
      </UDashboardNavbar>
    </template>

    <template #body>
      <!-- Filters -->
      <div class="flex flex-wrap items-center gap-3 mb-4">
        <USelect
          v-model="moduleFilter"
          :items="moduleOptions"
          value-key="value"
          class="min-w-[180px]"
        />

        <UInput
          v-model="dateFrom"
          type="date"
          class="w-40"
        />

        <span class="text-muted">to</span>

        <UInput
          v-model="dateTo"
          type="date"
          class="w-40"
        />
      </div>

      <!-- Info banner for device logs -->
      <div class="mb-4 p-3 bg-info/5 border border-info/20 rounded-lg flex items-center gap-3">
        <UIcon name="i-lucide-info" class="w-5 h-5 text-info shrink-0" />
        <p class="text-sm text-muted">
          Device operation logs (OPLOG) are synced automatically from attendance devices.
          They include user enrollments, settings changes, and admin actions performed on the device.
        </p>
      </div>

      <UTable
        ref="table"
        v-model:pagination="pagination"
        :pagination-options="{
          getPaginationRowModel: getPaginationRowModel()
        }"
        class="shrink-0"
        :data="logs"
        :columns="columns"
        :loading="loading"
        :ui="{
          base: 'table-fixed border-separate border-spacing-0',
          thead: '[&>tr]:bg-elevated/50 [&>tr]:after:content-none',
          tbody: '[&>tr]:last:[&>td]:border-b-0',
          th: 'py-2 first:rounded-l-lg last:rounded-r-lg border-y border-default first:border-l last:border-r',
          td: 'border-b border-default',
          separator: 'h-0'
        }"
      />

      <div class="flex items-center justify-between gap-3 border-t border-default pt-4 mt-auto">
        <div class="text-sm text-muted">
          Showing {{ logs.length }} logs
        </div>

        <div class="flex items-center gap-1.5">
          <UPagination
            :default-page="(table?.tableApi?.getState().pagination.pageIndex || 0) + 1"
            :items-per-page="table?.tableApi?.getState().pagination.pageSize"
            :total="table?.tableApi?.getFilteredRowModel().rows.length"
            @update:page="(p: number) => table?.tableApi?.setPageIndex(p - 1)"
          />
        </div>
      </div>
    </template>
  </UDashboardPanel>
</template>
