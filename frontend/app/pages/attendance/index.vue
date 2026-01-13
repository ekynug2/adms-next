<script setup lang="ts">
import type { TableColumn } from '@nuxt/ui'
import type { Attendance, Employee } from '~/types/models'
import { getPaginationRowModel } from '@tanstack/table-core'

const UAvatar = resolveComponent('UAvatar')
const UButton = resolveComponent('UButton')
const UBadge = resolveComponent('UBadge')

const toast = useToast()
const api = useApi()
const route = useRoute()
const table = useTemplateRef('table')

definePageMeta({ middleware: ['auth'] })

// State
const loading = ref(true)
const attendances = ref<Attendance[]>([])
const employees = ref<Employee[]>([])

// Filters
const searchQuery = ref('')
const dateFrom = ref('')
const dateTo = ref('')
const selectedEmployeeId = ref<number | undefined>(
  route.query.employee_id ? Number(route.query.employee_id) : undefined
)
const statusFilter = ref('all')

// Set default dates to today
onMounted(() => {
  const today = new Date()
  const formattedDate = today.toISOString().split('T')[0]
  dateFrom.value = formattedDate
  dateTo.value = formattedDate
  
  fetchEmployees()
  fetchAttendances()
})

// Fetch data
const fetchAttendances = async () => {
  loading.value = true
  try {
    attendances.value = await api.getAttendances({
      search: searchQuery.value,
      date_from: dateFrom.value,
      date_to: dateTo.value,
      employee_id: selectedEmployeeId.value
    })
  } catch (error) {
    console.error('Failed to fetch attendances:', error)
    toast.add({
      title: 'Error',
      description: 'Failed to fetch attendance records',
      color: 'error'
    })
  } finally {
    loading.value = false
  }
}

const fetchEmployees = async () => {
  try {
    employees.value = await api.getEmployees()
  } catch (error) {
    console.error('Failed to fetch employees:', error)
  }
}

// Watch filters
watch([searchQuery, dateFrom, dateTo, selectedEmployeeId, statusFilter], () => {
  fetchAttendances()
})

// Status options
const statusOptions = [
  { label: 'All', value: 'all' },
  { label: 'Check In', value: 'check_in' },
  { label: 'Check Out', value: 'check_out' },
  { label: 'Break Start', value: 'break_start' },
  { label: 'Break End', value: 'break_end' }
]

const getStatusColor = (status?: string) => {
  switch (status) {
    case 'check_in': return 'success'
    case 'check_out': return 'info'
    case 'break_start': return 'warning'
    case 'break_end': return 'neutral'
    default: return 'neutral'
  }
}

const getStatusLabel = (status?: string) => {
  return status?.replace('_', ' ').replace(/\b\w/g, l => l.toUpperCase()) || '-'
}

const getVerificationIcon = (mode?: string) => {
  switch (mode?.toLowerCase()) {
    case 'fp':
    case 'fingerprint': return 'i-lucide-fingerprint'
    case 'face': return 'i-lucide-scan-face'
    case 'card': return 'i-lucide-credit-card'
    case 'pwd':
    case 'password': return 'i-lucide-key'
    default: return 'i-lucide-help-circle'
  }
}

// Table columns
const columns: TableColumn<Attendance>[] = [
  {
    id: 'employee',
    header: 'Employee',
    cell: ({ row }) => {
      const employee = row.original.employee
      if (!employee) return '-'
      
      const fullName = `${employee.first_name} ${employee.last_name || ''}`.trim()
      const initials = fullName.split(' ').map(n => n[0]).join('').toUpperCase().slice(0, 2)
      
      return h('div', { class: 'flex items-center gap-3' }, [
        h(UAvatar, {
          src: employee.photo_path ? `/storage/${employee.photo_path}` : undefined,
          alt: fullName,
          text: initials,
          size: 'sm'
        }),
        h('div', {}, [
          h('p', { class: 'font-medium text-highlighted' }, fullName),
          h('p', { class: 'text-xs text-muted font-mono' }, employee.nik)
        ])
      ])
    }
  },
  {
    accessorKey: 'timestamp',
    header: 'Date & Time',
    cell: ({ row }) => {
      if (!row.original.timestamp) return '-'
      const date = new Date(row.original.timestamp)
      return h('div', {}, [
        h('p', { class: 'font-medium' }, date.toLocaleDateString('id-ID', {
          weekday: 'short',
          year: 'numeric',
          month: 'short',
          day: 'numeric'
        })),
        h('p', { class: 'text-sm text-muted' }, date.toLocaleTimeString('id-ID', {
          hour: '2-digit',
          minute: '2-digit',
          second: '2-digit'
        }))
      ])
    }
  },
  {
    accessorKey: 'status',
    header: 'Status',
    cell: ({ row }) => {
      return h(UBadge, {
        variant: 'subtle',
        color: getStatusColor(row.original.status)
      }, () => getStatusLabel(row.original.status))
    }
  },
  {
    accessorKey: 'verification_mode',
    header: 'Verification',
    cell: ({ row }) => {
      const mode = row.original.verification_mode
      return h('div', { class: 'flex items-center gap-2' }, [
        h('UIcon', { 
          name: getVerificationIcon(mode),
          class: 'w-4 h-4 text-muted'
        }),
        h('span', { class: 'capitalize' }, mode || '-')
      ])
    }
  },
  {
    accessorKey: 'device_sn',
    header: 'Device',
    cell: ({ row }) => h('span', { class: 'font-mono text-sm' }, row.original.device_sn || '-')
  },
  {
    id: 'photo',
    header: 'Photo',
    cell: ({ row }) => {
      if (!row.original.photo_path) {
        return h('span', { class: 'text-muted' }, 'No photo')
      }
      return h(UButton, {
        icon: 'i-lucide-image',
        variant: 'ghost',
        size: 'xs',
        color: 'neutral',
        label: 'View'
      })
    }
  }
]

// Pagination
const pagination = ref({
  pageIndex: 0,
  pageSize: 20
})

// Employee options for filter
const employeeOptions = computed(() => [
  { label: 'All Employees', value: undefined },
  ...employees.value.map(e => ({
    label: `${e.first_name} ${e.last_name || ''} (${e.nik})`,
    value: e.id
  }))
])

// Stats
const stats = computed(() => {
  const total = attendances.value.length
  const checkIn = attendances.value.filter(a => a.status === 'check_in').length
  const checkOut = attendances.value.filter(a => a.status === 'check_out').length
  
  return {
    total,
    checkIn,
    checkOut
  }
})

// Export function
const handleExport = () => {
  toast.add({
    title: 'Coming Soon',
    description: 'Export feature will be available soon',
    color: 'info'
  })
}
</script>

<template>
  <UDashboardPanel id="attendance">
    <template #header>
      <UDashboardNavbar title="Attendance Logs">
        <template #leading>
          <UDashboardSidebarCollapse />
        </template>

        <template #right>
          <UButton
            label="Export"
            icon="i-lucide-download"
            color="neutral"
            variant="outline"
            @click="handleExport"
          />
        </template>
      </UDashboardNavbar>
    </template>

    <template #body>
      <!-- Stats Cards -->
      <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
        <UCard>
          <div class="flex items-center gap-4">
            <div class="p-3 bg-primary/10 rounded-lg">
              <UIcon name="i-lucide-calendar-check" class="w-6 h-6 text-primary" />
            </div>
            <div>
              <p class="text-sm text-muted">Total Records</p>
              <p class="text-2xl font-bold">{{ stats.total }}</p>
            </div>
          </div>
        </UCard>

        <UCard>
          <div class="flex items-center gap-4">
            <div class="p-3 bg-success/10 rounded-lg">
              <UIcon name="i-lucide-log-in" class="w-6 h-6 text-success" />
            </div>
            <div>
              <p class="text-sm text-muted">Check In</p>
              <p class="text-2xl font-bold">{{ stats.checkIn }}</p>
            </div>
          </div>
        </UCard>

        <UCard>
          <div class="flex items-center gap-4">
            <div class="p-3 bg-info/10 rounded-lg">
              <UIcon name="i-lucide-log-out" class="w-6 h-6 text-info" />
            </div>
            <div>
              <p class="text-sm text-muted">Check Out</p>
              <p class="text-2xl font-bold">{{ stats.checkOut }}</p>
            </div>
          </div>
        </UCard>
      </div>

      <!-- Filters -->
      <div class="flex flex-wrap items-center gap-3 mb-4">
        <UInput
          v-model="searchQuery"
          class="max-w-xs"
          icon="i-lucide-search"
          placeholder="Search by name or NIK..."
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

        <USelect
          v-model="selectedEmployeeId"
          :items="employeeOptions"
          value-key="value"
          placeholder="Filter by employee"
          class="min-w-[200px]"
        />

        <USelect
          v-model="statusFilter"
          :items="statusOptions"
          value-key="value"
          placeholder="Filter by status"
          class="min-w-[150px]"
        />

        <UButton
          icon="i-lucide-refresh-cw"
          color="neutral"
          variant="ghost"
          @click="fetchAttendances"
        />
      </div>

      <UTable
        ref="table"
        v-model:pagination="pagination"
        :pagination-options="{
          getPaginationRowModel: getPaginationRowModel()
        }"
        class="shrink-0"
        :data="attendances"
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
          Showing {{ table?.tableApi?.getFilteredRowModel().rows.length || 0 }} records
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
