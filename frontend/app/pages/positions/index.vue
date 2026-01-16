<script setup lang="ts">
import type { TableColumn } from '@nuxt/ui'
import type { Position } from '~/types/models'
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
const positions = ref<Position[]>([])
const searchQuery = ref('')
const isAddModalOpen = ref(false)
const isEditModalOpen = ref(false)
const isDeleteModalOpen = ref(false)
const isBatchDeleteModalOpen = ref(false)
const selectedPosition = ref<Position | null>(null)
const rowSelection = ref({})

// Form state
const form = reactive({
  name: '',
  code: '',
  description: ''
})

// Fetch data
const fetchPositions = async () => {
  loading.value = true
  try {
    positions.value = await api.getPositions({ search: searchQuery.value })
  } catch (error) {
    console.error('Failed to fetch positions:', error)
    toast.add({
      title: 'Error',
      description: 'Failed to fetch positions',
      color: 'error'
    })
  } finally {
    loading.value = false
  }
}

onMounted(() => {
  fetchPositions()
})

// Watch search
watch(searchQuery, () => {
  fetchPositions()
})

// Table row actions
function getRowItems(row: Row<Position>) {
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
          description: 'Position ID copied to clipboard'
        })
      }
    },
    {
      type: 'separator'
    },
    {
      label: 'Edit Position',
      icon: 'i-lucide-edit',
      onSelect() {
        openEditModal(row.original)
      }
    },
    {
      label: 'View Employees',
      icon: 'i-lucide-users',
      onSelect() {
        navigateTo(`/employees?position_id=${row.original.id}`)
      }
    },
    {
      type: 'separator'
    },
    {
      label: 'Delete Position',
      icon: 'i-lucide-trash',
      color: 'error',
      onSelect() {
        openDeleteModal(row.original)
      }
    }
  ]
}

// Table columns
const columns: TableColumn<Position>[] = [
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
    header: 'Position Name',
    cell: ({ row }) => h('div', { class: 'flex items-center gap-2' }, [
      h('div', { class: 'p-2 bg-info/10 rounded-lg' }, [
        h('UIcon', { name: 'i-lucide-briefcase', class: 'w-4 h-4 text-info' })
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
    accessorKey: 'description',
    header: 'Description',
    cell: ({ row }) => {
      const desc = row.original.description
      if (!desc) return h('span', { class: 'text-muted' }, 'No description')
      
      const truncated = desc.length > 50 ? desc.slice(0, 50) + '...' : desc
      return h('span', { class: 'text-sm' }, truncated)
    }
  },
  {
    id: 'employees_count',
    header: 'Employees',
    cell: ({ row }) => {
      const count = row.original.employees?.length || 0
      return h(UBadge, {
        variant: 'subtle',
        color: count > 0 ? 'success' : 'neutral'
      }, () => `${count} employees`)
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
  form.name = ''
  form.code = ''
  form.description = ''
}

const openAddModal = () => {
  resetForm()
  isAddModalOpen.value = true
}

const openEditModal = (position: Position) => {
  selectedPosition.value = position
  form.name = position.name || ''
  form.code = position.code ?? ''
  form.description = position.description || ''
  isEditModalOpen.value = true
}

const openDeleteModal = (position: Position) => {
  selectedPosition.value = position
  isDeleteModalOpen.value = true
}

// CRUD handlers
const handleAdd = async () => {
  try {
    await api.createPosition(form)
    toast.add({
      title: 'Success',
      description: 'Position created successfully',
      color: 'success'
    })
    isAddModalOpen.value = false
    fetchPositions()
  } catch (error) {
    toast.add({
      title: 'Error',
      description: 'Failed to create position',
      color: 'error'
    })
  }
}

const handleEdit = async () => {
  if (!selectedPosition.value) return
  try {
    await api.updatePosition(selectedPosition.value.id, form)
    toast.add({
      title: 'Success',
      description: 'Position updated successfully',
      color: 'success'
    })
    isEditModalOpen.value = false
    fetchPositions()
  } catch (error) {
    toast.add({
      title: 'Error',
      description: 'Failed to update position',
      color: 'error'
    })
  }
}

const handleDelete = async () => {
  if (!selectedPosition.value) return
  try {
    await api.deletePosition(selectedPosition.value.id)
    toast.add({
      title: 'Success',
      description: 'Position deleted successfully',
      color: 'success'
    })
    isDeleteModalOpen.value = false
    fetchPositions()
  } catch (error) {
    toast.add({
      title: 'Error',
      description: 'Failed to delete position',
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
    await api.deletePositions(ids)
    toast.add({
      title: 'Success',
      description: `${ids.length} positions deleted successfully`,
      color: 'success'
    })
    isBatchDeleteModalOpen.value = false
    rowSelection.value = {} // Clear selection
    fetchPositions()
  } catch (error) {
    toast.add({
      title: 'Error',
      description: 'Failed to delete positions',
      color: 'error'
    })
  }
}
</script>

<template>
  <UDashboardPanel id="positions">
    <template #header>
      <UDashboardNavbar title="Positions">
        <template #leading>
          <UDashboardSidebarCollapse />
</template>

        <template #right>
          <UButton
            label="Add Position"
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
          placeholder="Search positions..."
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
        :data="positions"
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
            <h3 class="text-lg font-semibold">Add New Position</h3>
            <UButton
              icon="i-lucide-x"
              color="neutral"
              variant="ghost"
              @click="isAddModalOpen = false"
            />
          </div>
</template>

        <div class="space-y-4">
          <UFormField label="Position Name" required>
            <UInput v-model="form.name" placeholder="Enter position name" />
          </UFormField>

          <UFormField label="Code">
            <UInput v-model="form.code" placeholder="Enter position code (e.g., MGR, ENG)" />
          </UFormField>

          <UFormField label="Description">
            <UTextarea
              v-model="form.description"
              placeholder="Enter position description"
              :rows="3"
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
              label="Add Position"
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
            <h3 class="text-lg font-semibold">Edit Position</h3>
            <UButton
              icon="i-lucide-x"
              color="neutral"
              variant="ghost"
              @click="isEditModalOpen = false"
            />
          </div>
</template>

        <div class="space-y-4">
          <UFormField label="Position Name" required>
            <UInput v-model="form.name" placeholder="Enter position name" />
          </UFormField>

          <UFormField label="Code">
            <UInput v-model="form.code" placeholder="Enter position code (e.g., MGR, ENG)" />
          </UFormField>

          <UFormField label="Description">
            <UTextarea
              v-model="form.description"
              placeholder="Enter position description"
              :rows="3"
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
            <h3 class="text-lg font-semibold">Delete Position</h3>
          </div>
</template>

        <p class="text-muted">
          Are you sure you want to delete position <strong>{{ selectedPosition?.name }}</strong>?
          Employees with this position will need to be reassigned.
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
            <h3 class="text-lg font-semibold">Delete Selected Positions</h3>
          </div>
        </template>

        <p class="text-muted">
          Are you sure you want to delete <strong>{{ table?.tableApi?.getFilteredSelectedRowModel().rows.length }}</strong> positions?
          Employees with these positions will need to be reassigned.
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
