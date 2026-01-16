<script setup lang="ts">
import type { Device, Department } from '../../types/models' // Updated import
import { getPaginationRowModel } from '@tanstack/table-core'
import type { Row } from '@tanstack/table-core'
import type { TableColumn } from '@nuxt/ui'

const UButton = resolveComponent('UButton')
const UBadge = resolveComponent('UBadge')
const UDropdownMenu = resolveComponent('UDropdownMenu')
const UCheckbox = resolveComponent('UCheckbox')

const toast = useToast()
const api = useApi()
const table = useTemplateRef('table')

definePageMeta({ middleware: ['auth'] })

// State
const loading = ref(true)
const devices = ref<Device[]>([])
const departments = ref<Department[]>([])
const searchQuery = ref('')
const isAddModalOpen = ref(false)
const isEditModalOpen = ref(false)
const isDeleteModalOpen = ref(false)
const selectedDevice = ref<Device | null>(null)
const rowSelection = ref({})

// Form state
const form = reactive({
  sn: '',
  alias: '',
  ip_address: '',
  department_id: undefined as number | undefined,
  // Detailed Config
  trans_times: '00:00;14:00',
  trans_interval: 1,
  timezone: '7', // Default to WIB (UTC+7)
  realtime: true as boolean
})

// Fetch data
const fetchDevices = async () => {
  loading.value = true
  try {
    devices.value = await api.getDevices({ search: searchQuery.value })
  } catch (error) {
    console.error('Failed to fetch devices:', error)
    toast.add({
      title: 'Error',
      description: 'Failed to fetch devices',
      color: 'error'
    })
  } finally {
    loading.value = false
  }
}

const fetchDepartments = async () => {
    console.log('[DEBUG] fetchDepartments called')
    try {
        const result = await api.getDepartments()
        console.log('[DEBUG] getDepartments result:', result)
        departments.value = result
    } catch (e) {
        console.error('Failed to fetch departments', e)
    }
}

// Transform departments for USelectMenu (needs label property)
const departmentItems = computed(() => {
    return departments.value.map(dept => ({
        ...dept,
        label: dept.name // USelectMenu expects 'label' field
    }))
})

onMounted(async () => {
  console.log('[DEBUG] onMounted running')
  fetchDevices()
  await fetchDepartments()
  console.log('[DEBUG] departments.value:', departments.value)
})

// Watch search
watch(searchQuery, () => {
  fetchDevices()
})

// Device status helper
const getDeviceStatus = (device: Device) => {
  if (!device.department_id) return 'unauthorized'
  if (!device.last_activity) return 'offline'
  
  const lastActivity = new Date(device.last_activity)
  const now = new Date()
  const diffMinutes = (now.getTime() - lastActivity.getTime()) / (1000 * 60)
  
  return diffMinutes < 5 ? 'online' : 'offline'
}

const getStatusColor = (status: string) => {
  switch (status) {
    case 'online': return 'success'
    case 'offline': return 'neutral'
    case 'unauthorized': return 'warning'
    default: return 'neutral'
  }
}

// Table row actions
function getRowItems(row: Row<Device>) {
  const device = row.original
  return [
    {
      type: 'label',
      label: 'Actions'
    },
    {
      label: 'Copy SN',
      icon: 'i-lucide-copy',
      onSelect() {
        navigator.clipboard.writeText(device.sn)
        toast.add({
          title: 'Copied',
          description: 'Device SN copied to clipboard'
        })
      }
    },
    {
      type: 'separator'
    },
    {
      label: 'View Details',
      icon: 'i-lucide-eye',
      onSelect() {
        navigateTo(`/devices/${device.id}`)
      }
    },
    {
      label: 'Edit Device',
      icon: 'i-lucide-edit',
      onSelect() {
        openEditModal(device)
      }
    },
    {
      type: 'separator'
    },
    {
      type: 'label',
      label: 'Device Commands'
    },
    {
      label: 'Sync All Users',
      icon: 'i-lucide-users',
      onSelect() {
        handleDeviceCommand(device.sn, 'SYNC')
      }
    },
    {
      label: 'Upload Employees',
      icon: 'i-lucide-upload',
      onSelect() {
        openUploadEmployeesModal(device)
      }
    },
    {
      label: 'Get Info',
      icon: 'i-lucide-info',
      onSelect() {
        handleDeviceCommand(device.sn, 'INFO')
      }
    },
    {
      label: 'Check/Sync',
      icon: 'i-lucide-refresh-cw',
      onSelect() {
        handleDeviceCommand(device.sn, 'CHECK')
      }
    },
    {
      label: 'Reboot',
      icon: 'i-lucide-power',
      onSelect() {
        handleDeviceCommand(device.sn, 'REBOOT')
      }
    },
    {
      type: 'separator'
    },
    {
      label: 'Clear Attendance Log',
      icon: 'i-lucide-eraser',
      onSelect() {
        handleDeviceCommand(device.sn, 'CLEAR LOG')
      }
    },
    {
      label: 'Clear Attendance Photo',
      icon: 'i-lucide-image-off',
      onSelect() {
        handleDeviceCommand(device.sn, 'CLEAR PHOTO')
      }
    },
    {
      label: 'Unlock Door',
      icon: 'i-lucide-lock-open',
      onSelect() {
        handleDeviceCommand(device.sn, 'AC_UNLOCK')
      }
    },
    {
      type: 'separator'
    },
    {
      label: 'Delete Device',
      icon: 'i-lucide-trash',
      color: 'error',
      onSelect() {
        openDeleteModal(device)
      }
    }
  ]
}

// Upload Employees Modal state
const isUploadEmployeesModalOpen = ref(false)
const employees = ref<any[]>([])
const selectedEmployees = ref<number[]>([])
const loadingEmployees = ref(false)

const fetchEmployees = async () => {
    loadingEmployees.value = true
    try {
        employees.value = await api.getEmployees()
    } catch (e) {
        console.error('Failed to fetch employees', e)
    } finally {
        loadingEmployees.value = false
    }
}

const openUploadEmployeesModal = async (device: Device) => {
    selectedDevice.value = device
    selectedEmployees.value = []
    isUploadEmployeesModalOpen.value = true
    await fetchEmployees()
}

const toggleEmployee = (empId: number) => {
    const idx = selectedEmployees.value.indexOf(empId)
    if (idx >= 0) {
        selectedEmployees.value.splice(idx, 1)
    } else {
        selectedEmployees.value.push(empId)
    }
}

const handleUploadEmployees = async () => {
    if (!selectedDevice.value || selectedEmployees.value.length === 0) {
        toast.add({ title: 'No employees selected', color: 'warning' })
        return
    }
    
    try {
        for (const empId of selectedEmployees.value) {
            await api.uploadUserToDevice(selectedDevice.value.sn, empId)
        }
        toast.add({
            title: 'Upload Started',
            description: `${selectedEmployees.value.length} employee(s) queued for upload to ${selectedDevice.value.sn}`,
            color: 'success'
        })
        isUploadEmployeesModalOpen.value = false
    } catch (error) {
        toast.add({ title: 'Error', description: 'Failed to upload employees', color: 'error' })
    }
}

const handleUploadAllEmployees = async () => {
    if (!selectedDevice.value) return
    
    try {
        await api.syncDevices([selectedDevice.value.sn])
        toast.add({
            title: 'Sync Started',
            description: `All employees queued for upload to ${selectedDevice.value.sn}`,
            color: 'success'
        })
        isUploadEmployeesModalOpen.value = false
    } catch (error) {
        toast.add({ title: 'Error', description: 'Failed to sync employees', color: 'error' })
    }
}

// Single device command handler
const handleDeviceCommand = async (deviceSn: string, command: string) => {
    try {
        if (command === 'SYNC') {
            await api.syncDevices([deviceSn])
        } else {
            await api.sendBatchCommand([deviceSn], command)
        }
        toast.add({
            title: 'Command Sent',
            description: `${command} queued for ${deviceSn}`,
            color: 'success'
        })
    } catch (error) {
        toast.add({ title: 'Error', description: 'Failed to send command', color: 'error' })
    }
}

// Batch operations
const getSelectedDeviceSns = (): string[] => {
    const rows = table.value?.tableApi?.getFilteredSelectedRowModel().rows || []
    return rows.map((r: any) => r.original.sn)
}

const handleBatchCommand = async (command: string) => {
    const sns = getSelectedDeviceSns()
    if (sns.length === 0) {
        toast.add({ title: 'No devices selected', color: 'warning' })
        return
    }
    
    try {
        await api.sendBatchCommand(sns, command)
        toast.add({
            title: 'Batch Command Sent',
            description: `${command} queued for ${sns.length} device(s)`,
            color: 'success'
        })
        rowSelection.value = {}
    } catch (error) {
        toast.add({ title: 'Error', description: 'Failed to send batch command', color: 'error' })
    }
}

const handleBatchSync = async () => {
    const sns = getSelectedDeviceSns()
    if (sns.length === 0) {
        toast.add({ title: 'No devices selected', color: 'warning' })
        return
    }
    
    try {
        await api.syncDevices(sns)
        toast.add({
            title: 'Sync Started',
            description: `Sync commands created for ${sns.length} device(s)`,
            color: 'success'
        })
        rowSelection.value = {}
    } catch (error) {
        toast.add({ title: 'Error', description: 'Failed to sync devices', color: 'error' })
    }
}

const handleBatchUploadEmployees = async () => {
    const sns = getSelectedDeviceSns()
    if (sns.length === 0) {
        toast.add({ title: 'No devices selected', color: 'warning' })
        return
    }
    // For batch upload, just sync all employees to all selected devices
    try {
        await api.syncDevices(sns)
        toast.add({
            title: 'Batch Upload Started',
            description: `All employees queued for upload to ${sns.length} device(s)`,
            color: 'success'
        })
        rowSelection.value = {}
    } catch (error) {
        toast.add({ title: 'Error', description: 'Failed to upload employees', color: 'error' })
    }
}

const handleBatchDelete = async () => {
    const rows = table.value?.tableApi?.getFilteredSelectedRowModel().rows || []
    if (rows.length === 0) {
        toast.add({ title: 'No devices selected', color: 'warning' })
        return
    }

    if (!confirm(`Are you sure you want to delete ${rows.length} devices? This action cannot be undone.`)) {
        return
    }
    
    try {
        // Sequentially delete devices
        // Ideally backend should support batch delete, but loop is fine for now
        for (const row of rows) {
            await api.deleteDevice(row.original.id)
        }

        toast.add({
            title: 'Batch Delete Success',
            description: `Deleted ${rows.length} devices`,
            color: 'success'
        })
        rowSelection.value = {}
        fetchDevices()
    } catch (error) {
        toast.add({ title: 'Error', description: 'Failed to delete some devices', color: 'error' })
        fetchDevices() // Refresh to see what's left
    }
}

// Table columns
const columns: TableColumn<Device>[] = [
  {
    id: 'select',
    header: ({ table }) =>
      h(UCheckbox, {
        'modelValue': table.getIsSomePageRowsSelected()
          ? 'indeterminate'
          : table.getIsAllPageRowsSelected(),
        'onUpdate:modelValue': (value: boolean | 'indeterminate') =>
          table.toggleAllPageRowsSelected(!!value),
        'ariaLabel': 'Select all'
      }),
    cell: ({ row }) =>
      h(UCheckbox, {
        'modelValue': row.getIsSelected(),
        'onUpdate:modelValue': (value: boolean | 'indeterminate') => row.toggleSelected(!!value),
        'ariaLabel': 'Select row'
      })
  },
  {
    accessorKey: 'sn',
    header: 'Serial Number',
    cell: ({ row }) => h('span', { class: 'font-mono font-medium text-highlighted' }, row.original.sn)
  },
  {
    accessorKey: 'alias',
    header: 'Alias',
    cell: ({ row }) => row.original.alias || '-'
  },
  {
    accessorKey: 'ip_address',
    header: 'IP Address',
    cell: ({ row }) => h('span', { class: 'font-mono' }, row.original.ip_address || '-')
  },
  {
    accessorKey: 'user_count',
    header: 'Users',
    cell: ({ row }) => row.original.user_count ?? 0
  },
  {
    accessorKey: 'fp_count',
    header: 'Fingerprints',
    cell: ({ row }) => row.original.fp_count ?? 0
  },
  {
    accessorKey: 'face_count',
    header: 'Faces',
    cell: ({ row }) => row.original.face_count ?? 0
  },
  {
    id: 'status',
    header: 'Status',
    cell: ({ row }) => {
      const status = getDeviceStatus(row.original)
      return h(UBadge, {
        class: 'capitalize',
        variant: 'subtle',
        color: getStatusColor(status)
      }, () => status)
    }
  },
  {
    accessorKey: 'last_activity',
    header: 'Last Activity',
    cell: ({ row }) => {
      if (!row.original.last_activity) return '-'
      return new Date(row.original.last_activity).toLocaleString()
    }
  },
  {
    id: 'actions',
    cell: ({ row }) => {
      return h(
        'div',
        { class: 'text-right' },
        h(
          UDropdownMenu,
          {
            content: { align: 'end' },
            items: getRowItems(row)
          },
          () =>
            h(UButton, {
              icon: 'i-lucide-ellipsis-vertical',
              color: 'neutral',
              variant: 'ghost',
              class: 'ml-auto'
            })
        )
      )
    }
  }
]

// Pagination
const pagination = ref({
  pageIndex: 0,
  pageSize: 10
})

// Modal handlers
const openAddModal = () => {
  form.sn = ''
  form.alias = ''
  form.ip_address = ''
  form.department_id = undefined
  form.trans_times = '00:00;14:00'
  form.trans_interval = 1
  form.timezone = '7' // Default to WIB (Indonesia Western Time UTC+7)
  form.realtime = true
  isAddModalOpen.value = true
}

const openEditModal = (device: Device) => {
  selectedDevice.value = device
  form.sn = device.sn
  form.alias = device.alias || ''
  form.ip_address = device.ip_address || ''
  form.department_id = device.department_id
  form.trans_times = device.trans_times || '00:00;14:00'
  form.trans_interval = device.trans_interval || 1
  form.timezone = device.timezone || '7'
  form.realtime = Boolean(device.realtime) // Convert 0/1/undefined to boolean
  isEditModalOpen.value = true
}

const openDeleteModal = (device: Device) => {
  selectedDevice.value = device
  isDeleteModalOpen.value = true
}

// CRUD handlers
const handleAdd = async () => {
  try {
    const payload = {
      ...form,
      realtime: form.realtime ? 1 : 0 // Convert boolean to number for API
    }
    await api.createDevice(payload)
    toast.add({
      title: 'Success',
      description: 'Device created successfully',
      color: 'success'
    })
    isAddModalOpen.value = false
    fetchDevices()
  } catch (error) {
    toast.add({
      title: 'Error',
      description: 'Failed to create device',
      color: 'error'
    })
  }
}

const handleEdit = async () => {
  if (!selectedDevice.value) return
  try {
    const payload = {
      ...form,
      realtime: form.realtime ? 1 : 0 // Convert boolean to number for API
    }
    await api.updateDevice(selectedDevice.value.id, payload)
    toast.add({
      title: 'Success',
      description: 'Device updated successfully',
      color: 'success'
    })
    isEditModalOpen.value = false
    fetchDevices()
  } catch (error) {
    toast.add({
      title: 'Error',
      description: 'Failed to update device',
      color: 'error'
    })
  }
}

const handleDelete = async () => {
  if (!selectedDevice.value) return
  try {
    await api.deleteDevice(selectedDevice.value.id)
    toast.add({
      title: 'Success',
      description: 'Device deleted successfully',
      color: 'success'
    })
    isDeleteModalOpen.value = false
    fetchDevices()
  } catch (error) {
    toast.add({
      title: 'Error',
      description: 'Failed to delete device',
      color: 'error'
    })
  }
}
</script>

<template>
  <UDashboardPanel id="devices">
    <template #header>
      <UDashboardNavbar title="Devices">
        <template #leading>
          <UDashboardSidebarCollapse />
        </template>

        <template #right>
          <UButton
            label="Add Device"
            icon="i-lucide-plus"
            color="primary"
            @click="openAddModal"
          />
        </template>
      </UDashboardNavbar>
    </template>

    <template #body>
      <div class="flex flex-wrap items-center justify-between gap-1.5 mb-4">
        <UInput
          v-model="searchQuery"
          class="max-w-sm"
          icon="i-lucide-search"
          placeholder="Search devices..."
        />

        <div class="flex flex-wrap items-center gap-1.5">
          <!-- Batch Operations -->
          <template v-if="table?.tableApi?.getFilteredSelectedRowModel().rows.length">
            <UDropdownMenu :items="[
              [{ label: 'Upload All Employees', icon: 'i-lucide-upload', onSelect: () => handleBatchUploadEmployees() }],
              [{ label: 'Sync All Users', icon: 'i-lucide-users', onSelect: () => handleBatchSync() }],
              [{ label: 'Reboot', icon: 'i-lucide-power', onSelect: () => handleBatchCommand('REBOOT') }],
              [{ label: 'Check/Sync', icon: 'i-lucide-refresh-cw', onSelect: () => handleBatchCommand('CHECK') }],
              [{ label: 'Get Info', icon: 'i-lucide-info', onSelect: () => handleBatchCommand('INFO') }],
              [{ label: 'Clear Log', icon: 'i-lucide-eraser', onSelect: () => handleBatchCommand('CLEAR LOG') }],
              [{ label: 'Clear Photo', icon: 'i-lucide-image-off', onSelect: () => handleBatchCommand('CLEAR PHOTO') }],
              [{ label: 'Unlock Door', icon: 'i-lucide-lock-open', onSelect: () => handleBatchCommand('AC_UNLOCK') }]
            ]">
              <UButton
                label="Batch Actions"
                color="primary"
                variant="soft"
                icon="i-lucide-layers"
              >
                <template #trailing>
                  <UKbd>{{ table?.tableApi?.getFilteredSelectedRowModel().rows.length }}</UKbd>
                </template>
              </UButton>
            </UDropdownMenu>
            
            <UButton
              label="Delete"
              color="error"
              variant="subtle"
              icon="i-lucide-trash"
              @click="handleBatchDelete"
            />
          </template>
        </div>
      </div>

      <UTable
        ref="table"
        v-model:row-selection="rowSelection"
        v-model:pagination="pagination"
        :pagination-options="{
          getPaginationRowModel: getPaginationRowModel()
        }"
        class="shrink-0"
        :data="devices"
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
          {{ table?.tableApi?.getFilteredSelectedRowModel().rows.length || 0 }} of
          {{ table?.tableApi?.getFilteredRowModel().rows.length || 0 }} row(s) selected.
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

  <!-- Add Modal -->
  <UModal v-model:open="isAddModalOpen">
    <template #content>
      <UCard>
        <template #header>
          <div class="flex items-center justify-between">
            <h3 class="text-lg font-semibold">Add New Device</h3>
            <UButton
              icon="i-lucide-x"
              color="neutral"
              variant="ghost"
              @click="isAddModalOpen = false"
            />
          </div>
        </template>

        <div class="space-y-4">
          <UFormField label="Serial Number" required>
            <UInput v-model="form.sn" placeholder="Enter device serial number" />
          </UFormField>

          <UFormField label="Alias">
            <UInput v-model="form.alias" placeholder="Enter device alias" />
          </UFormField>

          <UFormField label="Department">
             <USelectMenu
                v-model="form.department_id"
                :items="departmentItems"
                value-key="id"
                placeholder="Select Department"
             />
          </UFormField>

          <UFormField label="IP Address">
            <UInput v-model="form.ip_address" placeholder="192.168.1.x" />
          </UFormField>

          <UDivider label="ADMS Configuration" />

          <div class="grid grid-cols-2 gap-4">
             <UFormField label="Trans Interval (min)">
                <UInput v-model="form.trans_interval" type="number" />
             </UFormField>
            
             <UFormField label="Realtime">
                <div class="flex items-center gap-3 pt-2">
                   <USwitch v-model="form.realtime" />
                   <span class="text-sm text-muted">{{ form.realtime ? 'Active' : 'Inactive' }}</span>
                </div>
             </UFormField>
          </div>

          <div class="grid grid-cols-2 gap-4">
             <UFormField label="Trans Times">
                <UInput v-model="form.trans_times" placeholder="00:00;14:00" />
             </UFormField>
             
             <UFormField label="Timezone (UTC offset)">
                <UInput v-model="form.timezone" placeholder="7" />
             </UFormField>
          </div>
        </div>

        <template #footer>
          <div class="flex justify-end gap-2">
            <UButton
              label="Cancel"
              color="neutral"
              variant="outline"
              @click="isAddModalOpen = false"
            />
            <UButton
              label="Add Device"
              color="primary"
              @click="handleAdd"
            />
          </div>
        </template>
      </UCard>
    </template>
  </UModal>

  <!-- Edit Modal -->
  <UModal v-model:open="isEditModalOpen">
    <template #content>
      <UCard>
        <template #header>
          <div class="flex items-center justify-between">
            <h3 class="text-lg font-semibold">Edit Device</h3>
            <UButton
              icon="i-lucide-x"
              color="neutral"
              variant="ghost"
              @click="isEditModalOpen = false"
            />
          </div>
        </template>

        <div class="space-y-4">
          <UFormField label="Serial Number" required>
            <UInput v-model="form.sn" placeholder="Enter device serial number" disabled />
          </UFormField>

          <UFormField label="Alias">
            <UInput v-model="form.alias" placeholder="Enter device alias" />
          </UFormField>

          <UFormField label="Department">
             <USelectMenu
                v-model="form.department_id"
                :items="departmentItems"
                value-key="id"
                placeholder="Select Department"
             />
          </UFormField>

          <UFormField label="IP Address">
            <UInput v-model="form.ip_address" placeholder="192.168.1.x" />
          </UFormField>

          <UDivider label="ADMS Configuration" />

          <div class="grid grid-cols-2 gap-4">
             <UFormField label="Trans Interval (min)">
                <UInput v-model="form.trans_interval" type="number" />
             </UFormField>
            
             <UFormField label="Realtime">
                <div class="flex items-center gap-3 pt-2">
                   <USwitch v-model="form.realtime" />
                   <span class="text-sm text-muted">{{ form.realtime ? 'Active' : 'Inactive' }}</span>
                </div>
             </UFormField>
          </div>

          <div class="grid grid-cols-2 gap-4">
             <UFormField label="Trans Times">
                <UInput v-model="form.trans_times" placeholder="00:00;14:00" />
             </UFormField>
             
             <UFormField label="Timezone (UTC offset)">
                <UInput v-model="form.timezone" placeholder="7" />
             </UFormField>
          </div>
        </div>

        <template #footer>
          <div class="flex justify-end gap-2">
            <UButton
              label="Cancel"
              color="neutral"
              variant="outline"
              @click="isEditModalOpen = false"
            />
            <UButton
              label="Save Changes"
              color="primary"
              @click="handleEdit"
            />
          </div>
        </template>
      </UCard>
    </template>
  </UModal>

  <!-- Upload Employees Modal -->
  <UModal v-model:open="isUploadEmployeesModalOpen">
    <template #content>
      <UCard>
        <template #header>
          <div class="flex items-center gap-3">
            <div class="p-2 bg-primary/10 rounded-full">
              <UIcon name="i-lucide-upload" class="w-5 h-5 text-primary" />
            </div>
            <h3 class="text-lg font-semibold">Upload Employees</h3>
          </div>
        </template>

        <p class="text-sm text-center text-muted mb-4">
            Upload employees to device <strong>{{ selectedDevice?.sn }}</strong>. 
            Select specific employees or upload all at once.
        </p>

        <div class="space-y-4">
          <!-- Quick Actions -->
          <div class="flex gap-2">
            <UButton
              label="Upload All Employees"
              icon="i-lucide-users"
              color="primary"
              variant="soft"
              class="flex-1"
              @click="handleUploadAllEmployees"
            />
          </div>

          <UDivider label="Or select specific employees" />

          <!-- Employee List -->
          <div v-if="loadingEmployees" class="flex items-center justify-center py-8">
            <UIcon name="i-lucide-loader-2" class="w-6 h-6 animate-spin text-muted" />
          </div>
          
          <div v-else class="max-h-64 overflow-y-auto border border-default rounded-lg">
            <div
              v-for="emp in employees"
              :key="emp.id"
              class="flex items-center gap-3 p-3 border-b border-default last:border-b-0 hover:bg-elevated/50 cursor-pointer"
              @click="toggleEmployee(emp.id)"
            >
              <UCheckbox 
                :model-value="selectedEmployees.includes(emp.id)"
                @click.stop
                @update:model-value="toggleEmployee(emp.id)"
              />
              <div class="flex-1">
                <p class="font-medium">{{ emp.first_name }} {{ emp.last_name }}</p>
                <p class="text-sm text-muted">NIK: {{ emp.nik }}</p>
              </div>
            </div>
            <div v-if="employees.length === 0" class="p-4 text-center text-muted">
              No employees found
            </div>
          </div>

          <p v-if="selectedEmployees.length > 0" class="text-sm text-primary text-center">
            {{ selectedEmployees.length }} employee(s) selected
          </p>
        </div>

        <template #footer>
          <div class="flex justify-end gap-2">
            <UButton
              label="Cancel"
              color="neutral"
              variant="outline"
              @click="isUploadEmployeesModalOpen = false"
            />
            <UButton
              label="Upload Selected"
              color="primary"
              icon="i-lucide-upload"
              :disabled="selectedEmployees.length === 0"
              @click="handleUploadEmployees"
            />
          </div>
        </template>
      </UCard>
    </template>
  </UModal>

  <!-- Delete Modal -->
  <UModal v-model:open="isDeleteModalOpen">
    <template #content>
      <UCard>
        <template #header>
          <div class="flex items-center gap-3">
            <div class="p-2 bg-error/10 rounded-full">
              <UIcon name="i-lucide-alert-triangle" class="w-5 h-5 text-error" />
            </div>
            <h3 class="text-lg font-semibold">Delete Device</h3>
          </div>
        </template>

        <p class="text-muted">
          Are you sure you want to delete device <strong>{{ selectedDevice?.sn }}</strong>?
          This action cannot be undone.
        </p>

        <template #footer>
          <div class="flex justify-end gap-2">
            <UButton
              label="Cancel"
              color="neutral"
              variant="outline"
              @click="isDeleteModalOpen = false"
            />
            <UButton
              label="Delete"
              color="error"
              @click="handleDelete"
            />
          </div>
        </template>
      </UCard>
    </template>
  </UModal>
</template>
