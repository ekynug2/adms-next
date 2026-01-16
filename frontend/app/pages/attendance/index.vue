<script setup lang="ts">
import type { TableColumn } from '@nuxt/ui'
import type { AttendanceSummary, Employee } from '~/types/models'
import { getPaginationRowModel } from '@tanstack/table-core'

const UAvatar = resolveComponent('UAvatar')
const UBadge = resolveComponent('UBadge')

const toast = useToast()
const api = useApi()
const route = useRoute()
const table = useTemplateRef('table')

definePageMeta({ middleware: ['auth'] })

// State
const loading = ref(true)
const attendances = ref<AttendanceSummary[]>([])
const employees = ref<Employee[]>([])

// Filters
const searchQuery = ref('')
const dateFrom = ref('')
const dateTo = ref('')
const selectedEmployeeId = ref<number | undefined>(
  route.query.employee_id ? Number(route.query.employee_id) : undefined
)

// Set default dates to today
onMounted(async () => {
  const today = new Date()
  // gunakan tanggal lokal (bukan UTC) supaya filter date_from/date_to akurat
  const pad = (n: number) => String(n).padStart(2, '0')
  const formattedDate = `${today.getFullYear()}-${pad(today.getMonth() + 1)}-${pad(today.getDate())}`

  dateFrom.value = formattedDate
  dateTo.value = formattedDate

  await fetchEmployees()
  await fetchAttendances()
})

// Fetch data - now returns attendance summaries (grouped by employee + date)
const fetchAttendances = async () => {
  loading.value = true
  try {
    const res = await api.getAttendanceSummaries({
      date_from: dateFrom.value,
      date_to: dateTo.value,
      employee_id: selectedEmployeeId.value
    })

    // Safety filter: pastikan UI hanya menampilkan tanggal yang dipilih
    const from = toYmd(dateFrom.value)
    const to = toYmd(dateTo.value)
    attendances.value = (res || []).filter((a: any) => {
      const d = toYmd(a?.work_date ?? a?.date)
      return isBetweenYmd(d, from, to)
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
watch([searchQuery, dateFrom, dateTo, selectedEmployeeId], () => {
  // jangan fetch kalau tanggal belum siap
  if (!dateFrom.value || !dateTo.value) return
  fetchAttendances()
})

const getVerifyIcon = (method?: string) => {
  switch (method?.toLowerCase()) {
    case 'fp':
    case 'fingerprint': return 'i-lucide-fingerprint'
    case 'face': return 'i-lucide-scan-face'
    case 'card': return 'i-lucide-credit-card'
    case 'pin':
    case 'password': return 'i-lucide-key'
    default: return 'i-lucide-help-circle'
  }
}

// Format time from HH:MM:SS to HH:MM
const formatTime = (time?: string) => {
  if (!time) return '-'
  return time.substring(0, 5)
}

// Normalize date string to YYYY-MM-DD
const toYmd = (d?: string) => {
  if (!d) return ''
  // if already YYYY-MM-DD
  if (/^\d{4}-\d{2}-\d{2}$/.test(d)) return d
  const dt = new Date(d)
  if (Number.isNaN(dt.getTime())) return ''
  const pad = (n: number) => String(n).padStart(2, '0')
  return `${dt.getFullYear()}-${pad(dt.getMonth() + 1)}-${pad(dt.getDate())}`
}

const isBetweenYmd = (d: string, from: string, to: string) => {
  if (!d || !from || !to) return true
  return d >= from && d <= to
}

// Calculate duration between clock_in and clock_out
const calculateDuration = (clockIn?: string, clockOut?: string) => {
  if (!clockIn || !clockOut) return null

  const inParts = clockIn.split(':').map(Number)
  const outParts = clockOut.split(':').map(Number)
  const inH = inParts[0] ?? 0
  const inM = inParts[1] ?? 0
  const outH = outParts[0] ?? 0
  const outM = outParts[1] ?? 0

  const inMinutes = inH * 60 + inM
  const outMinutes = outH * 60 + outM
  const duration = outMinutes - inMinutes

  if (duration < 0) return null

  const hours = Math.floor(duration / 60)
  const minutes = duration % 60

  return { hours, minutes, total: duration }
}

// Table columns - now for AttendanceSummary (grouped data)
const columns: TableColumn<AttendanceSummary>[] = [
  {
    id: 'employee',
    header: 'Employee',
    cell: ({ row }) => {
      const data: any = row.original || {}

      // API bisa mengembalikan field employee flat (first_name/last_name/nik)
      // atau nested object (employee: {...}) atau hanya employee_id.
      const nested = data.employee || data.Employee || data.user || data.User || null

      const toNum = (v: any): number | undefined => {
        if (v === null || v === undefined || v === '') return undefined
        const n = typeof v === 'number' ? v : Number(v)
        return Number.isFinite(n) ? n : undefined
      }

      // dukung berbagai nama field id dari backend
      const employeeId: number | undefined =
        toNum(nested?.id) ??
        toNum(data.employee_id) ??
        toNum(data.employeeId) ??
        toNum(data.user_id) ??
        toNum(data.userId) ??
        toNum(data.uid) ??
        toNum(data.user_uid) ??
        toNum(data.userUid)

      // beberapa sistem (ADMS/ZKTeco) pakai pin / work_code sebagai identifier
      const pin: string | undefined =
        (nested?.pin ?? nested?.PIN ?? data.pin ?? data.PIN ?? data.user_pin ?? data.userPin ?? data.work_code ?? data.workCode) ??
        undefined

      const nik: string | undefined =
        (nested?.nik ?? data.nik) ??
        undefined

      // coba resolve employee dari list employees dengan banyak kemungkinan key
      const resolved = employees.value.find((e: any) => {
        const eId = toNum(e?.id ?? e?.employee_id ?? e?.employeeId ?? e?.user_id ?? e?.userId ?? e?.uid)
        if (employeeId !== undefined && eId !== undefined && eId === employeeId) return true
        if (pin && (String(e?.pin ?? e?.work_code ?? e?.workCode ?? e?.nik) === String(pin))) return true
        if (nik && (String(e?.nik) === String(nik))) return true
        return false
      })

      const first_name = nested?.first_name ?? nested?.firstname ?? data.first_name ?? data.firstname ?? resolved?.first_name
      const last_name = nested?.last_name ?? nested?.lastname ?? data.last_name ?? data.lastname ?? resolved?.last_name

      // Jika masih tidak ketemu, tampilkan Unknown Employee (orphaned record)
      if (!first_name) return ''

      const fullName = `${first_name} ${last_name || ''}`.trim()
      const initials = fullName
        .split(' ')
        .filter(Boolean)
        .map((n: string) => n[0])
        .join('')
        .toUpperCase()
        .slice(0, 2)

      return h('div', { class: 'flex items-center gap-3' }, [
        h(UAvatar, {
          text: initials,
          size: 'sm'
        }),
        h('div', {}, [
          h('p', { class: 'font-medium text-highlighted' }, fullName),
          h('p', { class: 'text-xs text-muted font-mono' }, nik || pin || `ID: ${employeeId || '?'}`)
        ])
      ])
    }
  },
  {
    accessorKey: 'work_date',
    header: 'Date',
    cell: ({ row }) => {
      const dateStr = row.original.work_date
      if (!dateStr) return ''
      const date = new Date(dateStr)
      return h('p', { class: 'font-medium' }, date.toLocaleDateString('id-ID', {
        weekday: 'short',
        year: 'numeric',
        month: 'short',
        day: 'numeric'
      }))
    }
  },
  {
    id: 'clock_in',
    header: 'Clock In',
    cell: ({ row }) => {
      const time = row.original.clock_in_time || row.original.clock_in
      if (!time) return ''
      return h(UBadge, {
        variant: 'subtle',
        color: 'success',
        class: 'font-mono'
      }, () => formatTime(time))
    }
  },
  {
    id: 'clock_out',
    header: 'Clock Out',
    cell: ({ row }) => {
      const time = row.original.clock_out_time || row.original.clock_out
      if (!time) return ''
      return h(UBadge, {
        variant: 'subtle',
        color: 'info',
        class: 'font-mono'
      }, () => formatTime(time))
    }
  },
  {
    id: 'duration',
    header: 'Duration',
    cell: ({ row }) => {
      const inTime = row.original.clock_in_time || row.original.clock_in
      const outTime = row.original.clock_out_time || row.original.clock_out
      const duration = calculateDuration(inTime, outTime)

      if (!duration) return ''

      return h('span', { class: 'font-medium text-primary' },
        `${duration.hours}h ${duration.minutes}m`)
    }
  },
  {
    accessorKey: 'punch_count',
    header: 'Punches',
    cell: ({ row }) => {
      const count = row.original?.punch_count

      if (count === undefined) return ''

      return h(UBadge, {
        variant: 'subtle',
        color: count > 2 ? 'warning' : 'neutral'
      }, () => `${count}x`)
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
  const completed = attendances.value.filter(a => a.clock_in && a.clock_out).length
  const inProgress = attendances.value.filter(a => a.clock_in && !a.clock_out).length

  return {
    total,
    completed,
    inProgress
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
      <UDashboardNavbar title="Attendance Summary">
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
              <UIcon name="i-lucide-check-circle" class="w-6 h-6 text-success" />
            </div>
            <div>
              <p class="text-sm text-muted">Completed</p>
              <p class="text-2xl font-bold">{{ stats.completed }}</p>
            </div>
          </div>
        </UCard>

        <UCard>
          <div class="flex items-center gap-4">
            <div class="p-3 bg-warning/10 rounded-lg">
              <UIcon name="i-lucide-clock" class="w-6 h-6 text-warning" />
            </div>
            <div>
              <p class="text-sm text-muted">In Progress</p>
              <p class="text-2xl font-bold">{{ stats.inProgress }}</p>
            </div>
          </div>
        </UCard>
      </div>

      <!-- Filters -->
      <div class="flex flex-wrap items-center gap-3 mb-4">
        <UInput
          v-model="dateFrom"
          type="date"
          class="w-40"
          placeholder="From"
        />

        <span class="text-muted">to</span>

        <UInput
          v-model="dateTo"
          type="date"
          class="w-40"
          placeholder="To"
        />

        <USelect
          v-model="selectedEmployeeId"
          :items="employeeOptions"
          value-key="value"
          placeholder="Filter by employee"
          class="min-w-[200px]"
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
      >
        <template #empty-state>
          <div class="flex flex-col items-center justify-center py-12 gap-3 text-muted">
            <UIcon name="i-lucide-database" class="w-8 h-8" />
            <span class="text-sm">No attendance records found</span>
          </div>
        </template>
      </UTable>

      <div v-if="!loading && attendances.length > 0" class="flex items-center justify-between gap-3 border-t border-default pt-4 mt-auto">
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
