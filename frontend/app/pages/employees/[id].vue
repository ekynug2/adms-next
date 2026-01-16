<script setup lang="ts">
import type { Employee, Position } from '~/types/models'

const route = useRoute()
const api = useApi()
const toast = useToast()

const employeeId = Number(route.params.id)
const employee = ref<Employee | null>(null)
const positions = ref<Position[]>([])
const loading = ref(true)

// Modal State
const isEditModalOpen = ref(false)

// Form State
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

// Options
const genderOptions = [
  { label: 'Male', value: 'male' },
  { label: 'Female', value: 'female' }
]

const privilegeOptions = [
  { label: 'User', value: 0 },
  { label: 'Enroller', value: 2 },
  { label: 'Admin', value: 6 },
  { label: 'Super Admin', value: 14 }
]

const positionItems = computed(() => 
  positions.value.map(p => ({ label: p.name || 'Unknown', value: p.id }))
)

// Helpers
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

// Actions
const fetchEmployee = async () => {
  loading.value = true
  try {
    employee.value = await api.getEmployee(employeeId)
  } catch (error) {
    console.error('Failed to fetch employee:', error)
    toast.add({
      title: 'Error',
      description: 'Failed to fetch employee details',
      color: 'error'
    })
    navigateTo('/employees')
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

const openEditModal = () => {
  if (!employee.value) return
  form.nik = employee.value.nik
  form.first_name = employee.value.first_name
  form.last_name = employee.value.last_name || ''
  form.date_of_birth = employee.value.date_of_birth || ''
  form.gender = employee.value.gender || 'male'
  form.hire_date = employee.value.hire_date || ''
  form.position_id = employee.value.position_id
  form.device_privilege = employee.value.device_privilege ?? 0
  isEditModalOpen.value = true
}

const handleEdit = async () => {
  if (!employee.value) return
  try {
    await api.updateEmployee(employee.value.id, form)
    toast.add({
      title: 'Success',
      description: 'Employee updated successfully',
      color: 'success'
    })
    isEditModalOpen.value = false
    fetchEmployee() // Refresh data
  } catch (error) {
    toast.add({
      title: 'Error',
      description: 'Failed to update employee',
      color: 'error'
    })
  }
}

onMounted(() => {
  if (isNaN(employeeId)) {
    toast.add({ title: 'Invalid ID', description: 'Employee ID must be a number', color: 'error' })
    navigateTo('/employees')
    return
  }
  fetchEmployee()
  fetchPositions()
})

const fullName = computed(() => {
  if (!employee.value) return ''
  return `${employee.value.first_name} ${employee.value.last_name || ''}`.trim()
})

const initials = computed(() => {
  return fullName.value.split(' ').map(n => n[0]).join('').toUpperCase().slice(0, 2)
})
</script>

<template>
  <UDashboardPanel>
    <template #header>
      <UDashboardNavbar title="Employee Details">
        <template #leading>
          <UButton
            icon="i-lucide-arrow-left"
            label="Back"
            variant="ghost"
            to="/employees"
          />
        </template>
        <template #right>
            <UButton
                v-if="employee"
                label="Edit Employee" 
                icon="i-lucide-edit"
                variant="outline"
                @click="openEditModal"
            />
        </template>
      </UDashboardNavbar>
    </template>

    <template #body>
      <div v-if="loading" class="flex justify-center py-8">
        <UIcon name="i-lucide-loader-2" class="animate-spin w-8 h-8 text-primary" />
      </div>

      <div v-else-if="employee" class="space-y-6 max-w-5xl mx-auto w-full">
        <!-- Header Profile Card -->
        <UCard>
          <div class="flex flex-col sm:flex-row items-center gap-6">
            <UAvatar
              :src="employee.photo_path ? `/storage/${employee.photo_path}` : undefined"
              :alt="fullName"
              :text="initials"
              size="3xl"
              class="ring-4 ring-background"
            />
            
            <div class="text-center sm:text-left space-y-2 flex-1">
              <h2 class="text-2xl font-bold flex items-center justify-center sm:justify-start gap-3">
                {{ fullName }}
                <UBadge
                  :color="getPrivilegeColor(employee.device_privilege || 0)"
                  variant="subtle"
                  class="text-xs"
                >
                  {{ getPrivilegeLabel(employee.device_privilege || 0) }}
                </UBadge>
              </h2>
              
              <div class="text-muted flex flex-wrap items-center justify-center sm:justify-start gap-x-6 gap-y-2">
                <div class="flex items-center gap-2">
                    <UIcon name="i-lucide-briefcase" class="w-4 h-4" />
                    <span>{{ employee.position?.name || 'No Position' }}</span>
                </div>
                <div class="flex items-center gap-2">
                    <UIcon name="i-lucide-hash" class="w-4 h-4" />
                    <span class="font-mono">{{ employee.nik }}</span>
                </div>
              </div>
            </div>
          </div>
        </UCard>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
          <!-- Personal Information -->
          <UCard>
            <template #header>
              <div class="flex items-center gap-2">
                <UIcon name="i-lucide-user" class="w-5 h-5 text-primary" />
                <h3 class="font-semibold">Personal Information</h3>
              </div>
            </template>

            <dl class="divide-y divide-default">
              <div class="py-3 grid grid-cols-3 gap-4">
                <dt class="text-sm font-medium text-muted">First Name</dt>
                <dd class="text-sm col-span-2">{{ employee.first_name }}</dd>
              </div>
              <div class="py-3 grid grid-cols-3 gap-4">
                <dt class="text-sm font-medium text-muted">Last Name</dt>
                <dd class="text-sm col-span-2">{{ employee.last_name || '-' }}</dd>
              </div>
              <div class="py-3 grid grid-cols-3 gap-4">
                <dt class="text-sm font-medium text-muted">Gender</dt>
                <dd class="text-sm col-span-2 capitalize">
                  <span v-if="employee.gender" class="flex items-center gap-2">
                    <UIcon 
                        :name="employee.gender === 'male' ? 'i-lucide-mars' : 'i-lucide-venus'" 
                        :class="employee.gender === 'male' ? 'text-blue-500' : 'text-pink-500'"
                    />
                    {{ employee.gender }}
                  </span>
                  <span v-else>-</span>
                </dd>
              </div>
              <div class="py-3 grid grid-cols-3 gap-4">
                <dt class="text-sm font-medium text-muted">Date of Birth</dt>
                <dd class="text-sm col-span-2">
                  {{ employee.date_of_birth ? new Date(employee.date_of_birth).toLocaleDateString() : '-' }}
                </dd>
              </div>
            </dl>
          </UCard>

          <!-- Employment Details -->
          <UCard>
            <template #header>
              <div class="flex items-center gap-2">
                <UIcon name="i-lucide-building-2" class="w-5 h-5 text-primary" />
                <h3 class="font-semibold">Employment Details</h3>
              </div>
            </template>

            <dl class="divide-y divide-default">
              <div class="py-3 grid grid-cols-3 gap-4">
                <dt class="text-sm font-medium text-muted">Employee ID (NIK)</dt>
                <dd class="text-sm col-span-2 font-mono">{{ employee.nik }}</dd>
              </div>
              <div class="py-3 grid grid-cols-3 gap-4">
                <dt class="text-sm font-medium text-muted">Position</dt>
                <dd class="text-sm col-span-2">
                    {{ employee.position?.name || '-' }} 
                    <span v-if="employee.position?.department" class="text-muted ml-1">
                        ({{ employee.position.department.name }})
                    </span>
                </dd>
              </div>
              <div class="py-3 grid grid-cols-3 gap-4">
                <dt class="text-sm font-medium text-muted">Hire Date</dt>
                <dd class="text-sm col-span-2">
                  {{ employee.hire_date ? new Date(employee.hire_date).toLocaleDateString() : '-' }}
                </dd>
              </div>
              <div class="py-3 grid grid-cols-3 gap-4">
                <dt class="text-sm font-medium text-muted">Supervisor</dt>
                <dd class="text-sm col-span-2">
                    {{ employee.supervisor ? `${employee.supervisor.first_name} ${employee.supervisor.last_name || ''}` : '-' }}
                </dd>
              </div>
            </dl>
          </UCard>
        </div>
        
        <!-- Quick Actions -->
         <div class="flex gap-4">
            <UButton 
                block 
                color="primary" 
                variant="soft"
                icon="i-lucide-calendar-days"
                :to="`/attendance?employee_id=${employee.id}`"
            >
                View Attendance Records
            </UButton>
         </div>

      </div>
      
      <div v-else class="flex flex-col items-center justify-center py-12 text-muted">
        <UIcon name="i-lucide-user-x" class="w-12 h-12 mb-4" />
        <p>Employee not found</p>
        <UButton to="/employees" label="Back to List" class="mt-4" variant="outline" />
      </div>

    </template>
  </UDashboardPanel>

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
</template>
