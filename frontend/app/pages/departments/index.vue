<script setup lang="ts">
import type { TableColumn } from '@nuxt/ui'
import type { Department } from '~/types/models'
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
const departments = ref<Department[]>([])
const searchQuery = ref('')
const isAddModalOpen = ref(false)
const isEditModalOpen = ref(false)
const isDeleteModalOpen = ref(false)
const isBatchDeleteModalOpen = ref(false)
const selectedDepartment = ref<Department | null>(null)
const rowSelection = ref({})

// Form state
const form = reactive({
  name: '',
  code: '',
  parent_id: undefined as number | undefined
})

// Fetch data
const fetchDepartments = async () => {
  loading.value = true
  try {
    departments.value = await api.getDepartments({ search: searchQuery.value })
  } catch (error) {
    console.error('Failed to fetch departments:', error)
    toast.add({
      title: 'Error',
      description: 'Failed to fetch departments',
      color: 'error'
    })
  } finally {
    loading.value = false
  }
}

onMounted(() => {
  fetchDepartments()
})

// Watch search
watch(searchQuery, () => {
  fetchDepartments()
})

// Table row actions
function getRowItems(row: Row<Department>) {
  return [
    {
      type: 'label',
      label: 'Actions'
    },
    {
      label: 'Copy ID',
      icon: 'i-lucide-copy',
      onSelect() {
        navigator.clipboard.writeText(row.original.id.toString())
        toast.add({
          title: 'Copied',
          description: 'Department ID copied to clipboard'
        })
      }
    },
    {
      type: 'separator'
    },
    {
      label: 'Edit Department',
      icon: 'i-lucide-edit',
      onSelect() {
        openEditModal(row.original)
      }
    },
    {
      label: 'View Devices',
      icon: 'i-lucide-monitor',
      onSelect() {
        navigateTo(`/devices?department_id=${row.original.id}`)
      }
    },
    {
      type: 'separator'
    },
    {
      label: 'Delete Department',
      icon: 'i-lucide-trash',
      color: 'error',
      onSelect() {
        openDeleteModal(row.original)
      }
    }
  ]
}

// Table columns
const columns: TableColumn<Department>[] = [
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
    accessorKey: 'id',
    header: 'ID',
    cell: ({ row }) => h('span', { class: 'font-mono text-muted' }, `#${row.original.id}`)
  },
  {
    accessorKey: 'name',
    header: 'Name',
    cell: ({ row }) => h('div', { class: 'flex items-center gap-2' }, [
      h('div', { class: 'p-2 bg-primary/10 rounded-lg' }, [
        h('UIcon', { name: 'i-lucide-building-2', class: 'w-4 h-4 text-primary' })
      ]),
      h('span', { class: 'font-medium text-highlighted' }, row.original.name)
    ])
  },
  {
    accessorKey: 'code',
    header: 'Code',
    cell: ({ row }) => {
      if (!row.original.code) return '-'
      return h(UBadge, {
        variant: 'subtle',
        color: 'neutral'
      }, () => row.original.code)
    }
  },
  {
    id: 'parent',
    header: 'Parent Department',
    cell: ({ row }) => {
      if (!row.original.parent) return h('span', { class: 'text-muted' }, 'Root')
      return h('span', {}, row.original.parent.name)
    }
  },
  {
    id: 'devices_count',
    header: 'Devices',
    cell: ({ row }) => {
      const count = row.original.devices?.length || 0
      return h(UBadge, {
        variant: 'subtle',
        color: count > 0 ? 'success' : 'neutral'
      }, () => `${count} devices`)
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

// Parent department options
const parentOptions = computed(() => [
  { label: 'None (Root)', value: undefined },
  ...departments.value
    .filter(d => d.id !== selectedDepartment.value?.id)
    .map(d => ({ label: d.name, value: d.id }))
])

// Modal handlers
const resetForm = () => {
  form.name = ''
  form.code = ''
  form.parent_id = undefined
}

const openAddModal = () => {
  resetForm()
  isAddModalOpen.value = true
}

const openEditModal = (department: Department) => {
  selectedDepartment.value = department
  form.name = department.name
  form.code = department.code ?? ''
  form.parent_id = department.parent_id
  isEditModalOpen.value = true
}

const openDeleteModal = (department: Department) => {
  selectedDepartment.value = department
  isDeleteModalOpen.value = true
}

// CRUD handlers
const handleAdd = async () => {
  try {
    await api.createDepartment(form)
    toast.add({
      title: 'Success',
      description: 'Department created successfully',
      color: 'success'
    })
    isAddModalOpen.value = false
    fetchDepartments()
  } catch (error) {
    toast.add({
      title: 'Error',
      description: 'Failed to create department',
      color: 'error'
    })
  }
}

const handleEdit = async () => {
  if (!selectedDepartment.value) return
  try {
    await api.updateDepartment(selectedDepartment.value.id, form)
    toast.add({
      title: 'Success',
      description: 'Department updated successfully',
      color: 'success'
    })
    isEditModalOpen.value = false
    fetchDepartments()
  } catch (error) {
    toast.add({
      title: 'Error',
      description: 'Failed to update department',
      color: 'error'
    })
  }
}

const handleDelete = async () => {
  if (!selectedDepartment.value) return
  try {
    await api.deleteDepartment(selectedDepartment.value.id)
    toast.add({
      title: 'Success',
      description: 'Department deleted successfully',
      color: 'success'
    })
    isDeleteModalOpen.value = false
    fetchDepartments()
  } catch (error) {
    toast.add({
      title: 'Error',
      description: 'Failed to delete department',
      color: 'error'
    })
  }
}

const handleBatchDelete = () => {
    isBatchDeleteModalOpen.value = true
}

const confirmBatchDelete = async () => {
  const selectedRows = table.value?.tableApi?.getFilteredSelectedRowModel().rows
  if (!selectedRows || selectedRows.length === 0) return

  const ids = selectedRows.map(row => row.original.id)

  try {
    await api.deleteDepartments(ids)
    toast.add({
      title: 'Success',
      description: `${ids.length} departments deleted successfully`,
      color: 'success'
    })
    isBatchDeleteModalOpen.value = false
    rowSelection.value = {} // Clear selection
    fetchDepartments()
  } catch (error) {
    toast.add({
      title: 'Error',
      description: 'Failed to delete departments',
      color: 'error'
    })
  }
}
</script>

<template>
  <UDashboardPanel id="departments">
    <template #header>
      <UDashboardNavbar title="Departments">
        <template #leading>
          <UDashboardSidebarCollapse />
</template>

        <template #right>
          <UButton
            label="Add Department"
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
          placeholder="Search departments..."
        />

        <div class="flex flex-wrap items-center gap-1.5">
          <UButton
            v-if="table?.tableApi?.getFilteredSelectedRowModel().rows.length"
            label="Delete Selected"
            color="error"
            variant="subtle"
            icon="i-lucide-trash"
            @click="handleBatchDelete"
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
        :data="departments"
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
            <h3 class="text-lg font-semibold">Add New Department</h3>
            <UButton
              icon="i-lucide-x"
              color="neutral"
              variant="ghost"
              @click="isAddModalOpen = false"
            />
          </div>
</template>

        <div class="space-y-4">
          <UFormField label="Department Name" required>
            <UInput v-model="form.name" placeholder="Enter department name" />
          </UFormField>

          <UFormField label="Code">
            <UInput v-model="form.code" placeholder="Enter department code (e.g., HR, IT)" />
          </UFormField>

          <UFormField label="Parent Department">
            <USelect
              v-model="form.parent_id"
              :items="parentOptions"
              value-key="value"
              placeholder="Select parent department"
            />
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
              label="Add Department"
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
            <h3 class="text-lg font-semibold">Edit Department</h3>
            <UButton
              icon="i-lucide-x"
              color="neutral"
              variant="ghost"
              @click="isEditModalOpen = false"
            />
          </div>
</template>

        <div class="space-y-4">
          <UFormField label="Department Name" required>
            <UInput v-model="form.name" placeholder="Enter department name" />
          </UFormField>

          <UFormField label="Code">
            <UInput v-model="form.code" placeholder="Enter department code (e.g., HR, IT)" />
          </UFormField>

          <UFormField label="Parent Department">
            <USelect
              v-model="form.parent_id"
              :items="parentOptions"
              value-key="value"
              placeholder="Select parent department"
            />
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

  <!-- Delete Modal -->
  <UModal v-model:open="isDeleteModalOpen">
    <template #content>
      <UCard>
        <template #header>
          <div class="flex items-center gap-3">
            <div class="p-2 bg-error/10 rounded-full">
              <UIcon name="i-lucide-alert-triangle" class="w-5 h-5 text-error" />
            </div>
            <h3 class="text-lg font-semibold">Delete Department</h3>
          </div>
</template>

        <p class="text-muted">
          Are you sure you want to delete department <strong>{{ selectedDepartment?.name }}</strong>?
          This will also un-assign all devices from this department.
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
  <UModal v-model:open="isBatchDeleteModalOpen">
    <template #content>
      <UCard>
        <template #header>
          <div class="flex items-center gap-3">
            <div class="p-2 bg-error/10 rounded-full">
              <UIcon name="i-lucide-alert-triangle" class="w-5 h-5 text-error" />
            </div>
            <h3 class="text-lg font-semibold">Delete Selected Departments</h3>
          </div>
        </template>

        <p class="text-muted">
          Are you sure you want to delete <strong>{{ table?.tableApi?.getFilteredSelectedRowModel().rows.length }}</strong> departments?
          This will also un-assign all devices from these departments.
        </p>

        <template #footer>
          <div class="flex justify-end gap-2">
            <UButton
              label="Cancel"
              color="neutral"
              variant="outline"
              @click="isBatchDeleteModalOpen = false"
            />
            <UButton
              label="Delete All"
              color="error"
              @click="confirmBatchDelete"
            />
          </div>
        </template>
      </UCard>
    </template>
  </UModal>
</template>
