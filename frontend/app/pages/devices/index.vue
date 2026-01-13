<script setup lang="ts">
import type { TableColumn } from '@nuxt/ui'
import type { Device } from '../../types/models.d.ts'
import { getPaginationRowModel } from '@tanstack/table-core'
import type { Row } from '@tanstack/table-core'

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
  department_id: undefined as number | undefined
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

onMounted(() => {
  fetchDevices()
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
  return [
    {
      type: 'label',
      label: 'Actions'
    },
    {
      label: 'Copy SN',
      icon: 'i-lucide-copy',
      onSelect() {
        navigator.clipboard.writeText(row.original.sn)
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
      label: 'Edit Device',
      icon: 'i-lucide-edit',
      onSelect() {
        openEditModal(row.original)
      }
    },
    {
      label: 'Send Command',
      icon: 'i-lucide-terminal',
      onSelect() {
        openCommandModal(row.original)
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
        openDeleteModal(row.original)
      }
    }
  ]
}

// Command state
const isCommandModalOpen = ref(false)
const commandOptions = [
  { label: 'Reboot Device', value: 'REBOOT' },
  { label: 'Clear Attendance Log', value: 'CLEAR LOG' },
  { label: 'Check Configuration', value: 'CHECK' },
  { label: 'Get Device Info', value: 'INFO' },
  { label: 'Unlock Door', value: 'AC_UNLOCK' },
  { label: 'Alarm', value: 'AC_ALARM' },
  { label: 'Custom Command', value: 'CUSTOM' }
]
const commandForm = reactive({
  type: 'INFO',
  custom: ''
})

const openCommandModal = (device: Device) => {
  selectedDevice.value = device
  commandForm.type = 'INFO'
  commandForm.custom = ''
  isCommandModalOpen.value = true
}

const handleSendCommand = async () => {
    if (!selectedDevice.value) return
    
    let cmd = commandForm.type
    if (cmd === 'CUSTOM') {
        cmd = commandForm.custom
    }
    
    try {
        await api.sendDeviceCommand(selectedDevice.value.sn, cmd)
        toast.add({
            title: 'Command Sent',
            description: `Command ${cmd} queued for ${selectedDevice.value.sn}`,
            color: 'success'
        })
        isCommandModalOpen.value = false
    } catch (error) {
        toast.add({
            title: 'Error',
            description: 'Failed to send command',
            color: 'error'
        })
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
  isAddModalOpen.value = true
}

const openEditModal = (device: Device) => {
  selectedDevice.value = device
  form.sn = device.sn
  form.alias = device.alias || ''
  form.ip_address = device.ip_address || ''
  form.department_id = device.department_id
  isEditModalOpen.value = true
}

const openDeleteModal = (device: Device) => {
  selectedDevice.value = device
  isDeleteModalOpen.value = true
}

// CRUD handlers
const handleAdd = async () => {
  try {
    await api.createDevice(form)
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
    await api.updateDevice(selectedDevice.value.id, form)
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
          <UButton
            v-if="table?.tableApi?.getFilteredSelectedRowModel().rows.length"
            label="Delete Selected"
            color="error"
            variant="subtle"
            icon="i-lucide-trash"
          >
            <template #trailing>
              <UKbd>
                {{ table?.tableApi?.getFilteredSelectedRowModel().rows.length }}
              </UKbd>
            </template>
          </UButton>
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

          <UFormField label="IP Address">
            <UInput v-model="form.ip_address" placeholder="192.168.1.x" />
          </UFormField>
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

          <UFormField label="IP Address">
            <UInput v-model="form.ip_address" placeholder="192.168.1.x" />
          </UFormField>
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

  <!-- Command Modal -->
  <UModal v-model:open="isCommandModalOpen">
    <template #content>
      <UCard>
        <template #header>
          <div class="flex items-center gap-3">
            <div class="p-2 bg-primary/10 rounded-full">
              <UIcon name="i-lucide-terminal" class="w-5 h-5 text-primary" />
            </div>
            <h3 class="text-lg font-semibold">Send Command</h3>
          </div>
        </template>

        <p class="text-sm text-center text-muted mb-4">
            Sending command to <strong>{{ selectedDevice?.sn }}</strong>. The device will execute this command on the next heartbeat.
        </p>

        <div class="space-y-4">
          <UFormField label="Command Type">
            <USelect
              v-model="commandForm.type"
              :options="commandOptions"
              placeholder="Select a command"
            />
          </UFormField>

          <UFormField v-if="commandForm.type === 'CUSTOM'" label="Custom Command">
             <UInput v-model="commandForm.custom" placeholder="e.g. DATA QUERY ATTLOG" />
          </UFormField>
        </div>

        <template #footer>
          <div class="flex justify-end gap-2">
            <UButton
              label="Cancel"
              color="neutral"
              variant="outline"
              @click="isCommandModalOpen = false"
            />
            <UButton
              label="Send Command"
              color="primary"
              icon="i-lucide-send"
              @click="handleSendCommand"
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
