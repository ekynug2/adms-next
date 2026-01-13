<script setup lang="ts">
import type { TableColumn } from '@nuxt/ui'
import type { Employee } from '~/types/models'
import { getPaginationRowModel } from '@tanstack/table-core'
import type { Row } from '@tanstack/table-core'

const UAvatar = resolveComponent('UAvatar')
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
const employees = ref<Employee[]>([])
const positions = ref<{ id: number; name: string }[]>([])
const searchQuery = ref('')
const isAddModalOpen = ref(false)
const isEditModalOpen = ref(false)
const isDeleteModalOpen = ref(false)
const selectedEmployee = ref<Employee | null>(null)
const rowSelection = ref({})

// Form state
const form = reactive({
  nik: '',
  first_name: '',
  last_name: '',
  date_of_birth: '',
  gender: 'male' as 'male' | 'female',
  hire_date: '',
  position_id: undefined as number | undefined,
  device_privilege: 0
})

// Fetch data
const fetchEmployees = async () => {
  loading.value = true
  try {
    employees.value = await api.getEmployees({ search: searchQuery.value })
  } catch (error) {
    console.error('Failed to fetch employees:', error)
    toast.add({
      title: 'Error',
      description: 'Failed to fetch employees',
      color: 'error'
    })
  } finally {
    loading.value = false
  }
}

const fetchPositions = async () => {
  try {
    positions.value = await api.getPositions()
  } catch (error) {
    console.error('Failed to fetch positions:', error)
  }
}

onMounted(() => {
  fetchEmployees()
  fetchPositions()
})

// Watch search
watch(searchQuery, () => {
  fetchEmployees()
})

// Gender options
const genderOptions = [
  { label: 'Male', value: 'male' },
  { label: 'Female', value: 'female' }
]

// Privilege options
const privilegeOptions = [
  { label: 'User', value: 0 },
  { label: 'Enroller', value: 2 },
  { label: 'Admin', value: 6 },
  { label: 'Super Admin', value: 14 }
]

const getPrivilegeLabel = (privilege: number) => {
  const option = privilegeOptions.find(p => p.value === privilege)
  return option?.label || 'User'
}

const getPrivilegeColor = (privilege: number) => {
  switch (privilege) {
    case 14: return 'error'
    case 6: return 'warning'
    case 2: return 'info'
    default: return 'neutral'
  }
}

// Table row actions
function getRowItems(row: Row<Employee>) {
  return [
    {
      type: 'label',
      label: 'Actions'
    },
    {
      label: 'Copy NIK',
      icon: 'i-lucide-copy',
      onSelect() {
        navigator.clipboard.writeText(row.original.nik)
        toast.add({
          title: 'Copied',
          description: 'Employee NIK copied to clipboard'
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
        navigateTo(`/employees/${row.original.id}`)
      }
    },
    {
      label: 'Edit Employee',
      icon: 'i-lucide-edit',
      onSelect() {
        openEditModal(row.original)
      }
    },
    {
      label: 'View Attendance',
      icon: 'i-lucide-calendar-check',
      onSelect() {
        navigateTo(`/attendance?employee_id=${row.original.id}`)
      }
    },
    {
      type: 'separator'
    },
    {
      label: 'Delete Employee',
      icon: 'i-lucide-trash',
      color: 'error',
      onSelect() {
        openDeleteModal(row.original)
      }
    }
  ]
}

// Table columns
const columns: TableColumn<Employee>[] = [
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
    accessorKey: 'nik',
    header: 'NIK',
    cell: ({ row }) => h('span', { class: 'font-mono font-medium text-highlighted' }, row.original.nik)
  },
  {
    id: 'name',
    header: 'Name',
    cell: ({ row }) => {
      const fullName = `${row.original.first_name} ${row.original.last_name || ''}`.trim()
      const initials = fullName.split(' ').map(n => n[0]).join('').toUpperCase().slice(0, 2)
      return h('div', { class: 'flex items-center gap-3' }, [
        h(UAvatar, {
          src: row.original.photo_path ? `/storage/${row.original.photo_path}` : undefined,
          alt: fullName,
          text: initials,
          size: 'sm'
        }),
        h('div', {}, [
          h('p', { class: 'font-medium text-highlighted' }, fullName),
          h('p', { class: 'text-xs text-muted' }, row.original.position?.name || '-')
        ])
      ])
    }
  },
  {
    accessorKey: 'gender',
    header: 'Gender',
    cell: ({ row }) => {
      const gender = row.original.gender
      return h(UBadge, {
        class: 'capitalize',
        variant: 'subtle',
        color: gender === 'male' ? 'info' : 'pink'
      }, () => gender || '-')
    }
  },
  {
    accessorKey: 'hire_date',
    header: 'Hire Date',
    cell: ({ row }) => {
      if (!row.original.hire_date) return '-'
      return new Date(row.original.hire_date).toLocaleDateString()
    }
  },
  {
    accessorKey: 'device_privilege',
    header: 'Privilege',
    cell: ({ row }) => {
      const privilege = row.original.device_privilege ?? 0
      return h(UBadge, {
        variant: 'subtle',
        color: getPrivilegeColor(privilege)
      }, () => getPrivilegeLabel(privilege))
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
const resetForm = () => {
  form.nik = ''
  form.first_name = ''
  form.last_name = ''
  form.date_of_birth = ''
  form.gender = 'male'
  form.hire_date = ''
  form.position_id = undefined
  form.device_privilege = 0
}

const openAddModal = () => {
  resetForm()
  isAddModalOpen.value = true
}

const openEditModal = (employee: Employee) => {
  selectedEmployee.value = employee
  form.nik = employee.nik
  form.first_name = employee.first_name
  form.last_name = employee.last_name || ''
  form.date_of_birth = employee.date_of_birth || ''
  form.gender = employee.gender || 'male'
  form.hire_date = employee.hire_date || ''
  form.position_id = employee.position_id
  form.device_privilege = employee.device_privilege ?? 0
  isEditModalOpen.value = true
}

const openDeleteModal = (employee: Employee) => {
  selectedEmployee.value = employee
  isDeleteModalOpen.value = true
}

// CRUD handlers
const handleAdd = async () => {
  try {
    await api.createEmployee(form)
    toast.add({
      title: 'Success',
      description: 'Employee created successfully',
      color: 'success'
    })
    isAddModalOpen.value = false
    fetchEmployees()
  } catch (error) {
    toast.add({
      title: 'Error',
      description: 'Failed to create employee',
      color: 'error'
    })
  }
}

const handleEdit = async () => {
  if (!selectedEmployee.value) return
  try {
    await api.updateEmployee(selectedEmployee.value.id, form)
    toast.add({
      title: 'Success',
      description: 'Employee updated successfully',
      color: 'success'
    })
    isEditModalOpen.value = false
    fetchEmployees()
  } catch (error) {
    toast.add({
      title: 'Error',
      description: 'Failed to update employee',
      color: 'error'
    })
  }
}

const handleDelete = async () => {
  if (!selectedEmployee.value) return
  try {
    await api.deleteEmployee(selectedEmployee.value.id)
    toast.add({
      title: 'Success',
      description: 'Employee deleted successfully',
      color: 'success'
    })
    isDeleteModalOpen.value = false
    fetchEmployees()
  } catch (error) {
    toast.add({
      title: 'Error',
      description: 'Failed to delete employee',
      color: 'error'
    })
  }
}

// Position items for select
const positionItems = computed(() => 
  positions.value.map(p => ({ label: p.name, value: p.id }))
)
</script>

<template>
  <UDashboardPanel id="employees">
    <template #header>
      <UDashboardNavbar title="Employees">
        <template #leading>
          <UDashboardSidebarCollapse />
        </template>

        <template #right>
          <UButton
            label="Add Employee"
            icon="i-lucide-user-plus"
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
          placeholder="Search employees..."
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
        :data="employees"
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
      <UCard class="min-w-[500px]">
        <template #header>
          <div class="flex items-center justify-between">
            <h3 class="text-lg font-semibold">Add New Employee</h3>
            <UButton
              icon="i-lucide-x"
              color="neutral"
              variant="ghost"
              @click="isAddModalOpen = false"
            />
          </div>
        </template>

        <div class="space-y-4">
          <div class="grid grid-cols-2 gap-4">
            <UFormField label="NIK" required>
              <UInput v-model="form.nik" placeholder="Employee ID" />
            </UFormField>

            <UFormField label="Privilege">
              <USelect
                v-model="form.device_privilege"
                :items="privilegeOptions"
                value-key="value"
              />
            </UFormField>
          </div>

          <div class="grid grid-cols-2 gap-4">
            <UFormField label="First Name" required>
              <UInput v-model="form.first_name" placeholder="First name" />
            </UFormField>

            <UFormField label="Last Name">
              <UInput v-model="form.last_name" placeholder="Last name" />
            </UFormField>
          </div>

          <div class="grid grid-cols-2 gap-4">
            <UFormField label="Date of Birth">
              <UInput v-model="form.date_of_birth" type="date" />
            </UFormField>

            <UFormField label="Gender">
              <USelect
                v-model="form.gender"
                :items="genderOptions"
                value-key="value"
              />
            </UFormField>
          </div>

          <div class="grid grid-cols-2 gap-4">
            <UFormField label="Hire Date">
              <UInput v-model="form.hire_date" type="date" />
            </UFormField>

            <UFormField label="Position">
              <USelect
                v-model="form.position_id"
                :items="positionItems"
                value-key="value"
                placeholder="Select position"
              />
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
              label="Add Employee"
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
      <UCard class="min-w-[500px]">
        <template #header>
          <div class="flex items-center justify-between">
            <h3 class="text-lg font-semibold">Edit Employee</h3>
            <UButton
              icon="i-lucide-x"
              color="neutral"
              variant="ghost"
              @click="isEditModalOpen = false"
            />
          </div>
        </template>

        <div class="space-y-4">
          <div class="grid grid-cols-2 gap-4">
            <UFormField label="NIK" required>
              <UInput v-model="form.nik" placeholder="Employee ID" disabled />
            </UFormField>

            <UFormField label="Privilege">
              <USelect
                v-model="form.device_privilege"
                :items="privilegeOptions"
                value-key="value"
              />
            </UFormField>
          </div>

          <div class="grid grid-cols-2 gap-4">
            <UFormField label="First Name" required>
              <UInput v-model="form.first_name" placeholder="First name" />
            </UFormField>

            <UFormField label="Last Name">
              <UInput v-model="form.last_name" placeholder="Last name" />
            </UFormField>
          </div>

          <div class="grid grid-cols-2 gap-4">
            <UFormField label="Date of Birth">
              <UInput v-model="form.date_of_birth" type="date" />
            </UFormField>

            <UFormField label="Gender">
              <USelect
                v-model="form.gender"
                :items="genderOptions"
                value-key="value"
              />
            </UFormField>
          </div>

          <div class="grid grid-cols-2 gap-4">
            <UFormField label="Hire Date">
              <UInput v-model="form.hire_date" type="date" />
            </UFormField>

            <UFormField label="Position">
              <USelect
                v-model="form.position_id"
                :items="positionItems"
                value-key="value"
                placeholder="Select position"
              />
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

  <!-- Delete Modal -->
  <UModal v-model:open="isDeleteModalOpen">
    <template #content>
      <UCard>
        <template #header>
          <div class="flex items-center gap-3">
            <div class="p-2 bg-error/10 rounded-full">
              <UIcon name="i-lucide-alert-triangle" class="w-5 h-5 text-error" />
            </div>
            <h3 class="text-lg font-semibold">Delete Employee</h3>
          </div>
        </template>

        <p class="text-muted">
          Are you sure you want to delete employee 
          <strong>{{ selectedEmployee?.first_name }} {{ selectedEmployee?.last_name }}</strong>
          ({{ selectedEmployee?.nik }})?
          This will also delete all related attendance records.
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
