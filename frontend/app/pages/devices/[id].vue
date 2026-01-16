<script setup lang="ts">
import type { Device, Department } from '../../types/models'

const route = useRoute()
const router = useRouter()
const api = useApi()
const toast = useToast()

const deviceId = computed(() => Number(route.params.id))
const loading = ref(true)
const device = ref<Device | null>(null)
const departments = ref<Department[]>([])

// Actions
const isEditModalOpen = ref(false)
const isDeleteModalOpen = ref(false)

// Form state
const form = reactive({
  sn: '',
  alias: '',
  ip_address: '',
  department_id: undefined as number | undefined,
  trans_times: '',
  trans_interval: 1,
  timezone: '7', // Default to WIB (UTC+7)
  realtime: true as boolean
})

watch(isEditModalOpen, (isOpen) => {
    if (isOpen && device.value) {
        form.sn = device.value.sn
        form.alias = device.value.alias || ''
        form.ip_address = device.value.ip_address || ''
        form.department_id = device.value.department_id
        form.trans_times = device.value.trans_times || '00:00;14:00'
        form.trans_interval = device.value.trans_interval || 1
        form.timezone = device.value.timezone || '7'
        form.realtime = Boolean(device.value.realtime) // Convert 0/1 to boolean
    }
})

const handleEdit = async () => {
    // ... existing ... 
    if (!device.value) return
    loading.value = true
    try {
        const payload = {
            ...form,
            realtime: form.realtime ? 1 : 0 // Convert boolean to number for API
        }
        const updated = await api.updateDevice(device.value.id, payload)
        device.value = updated
        toast.add({
        title: 'Success',
        description: 'Device updated successfully',
        color: 'success'
        })
        isEditModalOpen.value = false
    } catch (error) {
        toast.add({
        title: 'Error',
        description: 'Failed to update device',
        color: 'error'
        })
    } finally {
        loading.value = false
    }
}

const fetchDevice = async () => {
  loading.value = true
  try {
    device.value = await api.getDevice(deviceId.value)
  } catch (error) {
    console.error('Failed to fetch device:', error)
    toast.add({
      title: 'Error',
      description: 'Failed to fetch device details',
      color: 'error'
    })
    router.push('/devices')
  } finally {
    loading.value = false
  }
}

const fetchDepartments = async () => {
    try {
        departments.value = await api.getDepartments()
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

onMounted(() => {
  fetchDevice()
  fetchDepartments()
})

// Device status helper (duplicated from index, could be a composable)
const getDeviceStatus = (d: Device) => {
  if (!d.department_id) return 'unauthorized'
  if (!d.last_activity) return 'offline'
  
  const lastActivity = new Date(d.last_activity)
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

// Delete handler
const handleDelete = async () => {
    try {
        await api.deleteDevice(deviceId.value)
        toast.add({
            title: 'Success',
            description: 'Device deleted',
            color: 'success'
        })
        router.push('/devices')
    } catch (e) {
        toast.add({
            title: 'Error',
            description: 'Failed to delete device',
            color: 'error'
        })
    }
}

</script>

<template>
  <UDashboardPanel>
    <template #header>
      <UDashboardNavbar :title="device?.alias || 'Device Details'">
        <template #leading>
            <UButton icon="i-lucide-arrow-left" variant="ghost" to="/devices" />
        </template>
        
        <template #right>
             <UButton
                label="Edit"
                icon="i-lucide-edit"
                variant="ghost"
                @click="isEditModalOpen = true"
            />
            <UButton
                label="Delete"
                icon="i-lucide-trash"
                color="error"
                variant="ghost"
                @click="isDeleteModalOpen = true"
            />
        </template>
      </UDashboardNavbar>
    </template>

    <template #body>
      <div v-if="loading" class="flex flex-col items-center justify-center py-12">
        <UIcon name="i-lucide-loader-2" class="w-8 h-8 animate-spin text-muted" />
        <p class="mt-2 text-sm text-muted">Loading device details...</p>
      </div>

      <div v-else-if="device" class="space-y-6">
        <!-- Header Card -->
        <UCard>
           <div class="flex items-start justify-between">
               <div class="flex items-center gap-4">
                   <div class="p-3 bg-primary/10 rounded-lg">
                       <UIcon name="i-lucide-monitor-smartphone" class="w-8 h-8 text-primary" />
                   </div>
                   <div>
                       <h2 class="text-xl font-bold">{{ device.alias || 'Unnamed Device' }}</h2>
                       <div class="flex items-center gap-2 mt-1">
                           <UBadge :color="getStatusColor(getDeviceStatus(device))" variant="subtle">
                               {{ getDeviceStatus(device) }}
                           </UBadge>
                           <span class="text-xs text-muted font-mono">{{ device.sn }}</span>
                       </div>
                   </div>
               </div>
               
               <div class="text-right">
                   <div class="text-sm text-muted">Last Activity</div>
                   <div class="font-medium">
                       {{ device.last_activity ? new Date(device.last_activity).toLocaleString() : 'Never' }}
                   </div>
               </div>
           </div>
        </UCard>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <!-- General Info -->
            <UCard>
                <template #header>
                    <h3 class="font-semibold text-sm text-muted uppercase">General Information</h3>
                </template>
                <dl class="space-y-3 text-sm">
                    <div class="flex justify-between">
                        <dt class="text-muted">Serial Number</dt>
                        <dd class="font-mono font-medium">{{ device.sn }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-muted">IP Address</dt>
                        <dd class="font-mono">{{ device.ip_address || '-' }}</dd>
                    </div>
                     <div class="flex justify-between">
                        <dt class="text-muted">Department</dt>
                        <dd>{{ device.department?.name || 'Unassigned' }}</dd>
                    </div>
                </dl>
            </UCard>

            <!-- Device Stats -->
            <UCard>
                <template #header>
                    <h3 class="font-semibold text-sm text-muted uppercase">Device Statistics</h3>
                </template>
                 <dl class="space-y-3 text-sm">
                    <div class="flex justify-between">
                        <dt class="text-muted">Users</dt>
                        <dd>{{ device.user_count || 0 }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-muted">Fingerprints</dt>
                        <dd>{{ device.fp_count || 0 }}</dd>
                    </div>
                     <div class="flex justify-between">
                        <dt class="text-muted">Faces</dt>
                        <dd>{{ device.face_count || 0 }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-muted">Transactions</dt>
                        <dd>{{ device.transaction_count || 0 }}</dd>
                    </div>
                </dl>
            </UCard>
            
            <!-- System Info -->
            <UCard>
                <template #header>
                    <h3 class="font-semibold text-sm text-muted uppercase">System Info</h3>
                </template>
                 <dl class="space-y-3 text-sm">
                    <div class="flex justify-between">
                        <dt class="text-muted">Firmware Version</dt>
                        <dd class="font-mono text-xs">{{ device.fw_ver || '-' }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-muted">Push Version</dt>
                        <dd>{{ device.push_version || '-' }}</dd>
                    </div>
                     <div class="flex justify-between">
                        <dt class="text-muted">Language</dt>
                        <dd>{{ device.dev_language || '-' }}</dd>
                    </div>
                </dl>
            </UCard>
        </div>

        <!-- ADMS Configuration -->
        <UCard>
            <template #header>
                <div class="flex items-center gap-2">
                    <UIcon name="i-lucide-settings" class="w-4 h-4 text-primary" />
                    <h3 class="font-semibold">ADMS Configuration</h3>
                </div>
            </template>
            <div class="grid grid-cols-1 md:grid-cols-4 gap-6 text-sm">
                 <div>
                    <div class="text-muted mb-1">Trans Interval</div>
                    <div class="font-medium">{{ device.trans_interval }} mins</div>
                </div>
                <div>
                    <div class="text-muted mb-1">Realtime Push</div>
                    <div class="font-medium">
                        <UIcon :name="device.realtime ? 'i-lucide-check-circle' : 'i-lucide-x-circle'" 
                               :class="device.realtime ? 'text-success' : 'text-neutral'" class="w-4 h-4 inline mr-1" />
                        {{ device.realtime ? 'Enabled' : 'Disabled' }}
                    </div>
                </div>
                <div>
                    <div class="text-muted mb-1">Trans Times</div>
                    <div class="font-mono">{{ device.trans_times || '-' }}</div>
                </div>
                <div>
                    <div class="text-muted mb-1">Timezone</div>
                    <div>{{ device.timezone || 'Default' }}</div>
                </div>
                 <div>
                    <div class="text-muted mb-1">Log Stamp</div>
                    <div>{{ device.log_stamp || 0 }}</div>
                </div>
                 <div>
                    <div class="text-muted mb-1">Op Stamp</div>
                    <div>{{ device.op_stamp || 0 }}</div>
                </div>
                  <div>
                    <div class="text-muted mb-1">Photo Stamp</div>
                    <div>{{ device.photo_stamp || 0 }}</div>
                </div>
            </div>
        </UCard>
      </div>

      <!-- Edit Modal -->
      <UModal v-model:open="isEditModalOpen" :prevent-close="loading">
        <template #content>
            <UCard>
                <template #header>
                    <div class="flex items-center justify-between">
                        <h3 class="text-lg font-semibold">Edit Device</h3>
                        <UButton icon="i-lucide-x" color="neutral" variant="ghost" @click="isEditModalOpen = false" />
                    </div>
                </template>

                 <div class="space-y-4">
                    <UFormField label="Serial Number" required>
                        <UInput v-model="form.sn" disabled />
                    </UFormField>

                    <UFormField label="Alias">
                        <UInput v-model="form.alias" />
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
                        <UInput v-model="form.ip_address" />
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
                            <UButton label="Cancel" color="neutral" variant="outline" @click="isEditModalOpen = false" />
                            <UButton label="Save Changes" color="primary" @click="handleEdit" :loading="loading" />
                        </div>
                </template>
            </UCard>
        </template>
      </UModal>
       <!-- Delete Confirmation -->
       <UModal v-model:open="isDeleteModalOpen">
            <template #content>
                <UCard>
                    <template #header>
                         <h3 class="text-lg font-semibold">Confirm Deletion</h3>
                    </template>
                    <p>Are you sure you want to delete this device? This action cannot be undone.</p>
                     <template #footer>
                        <div class="flex justify-end gap-2">
                            <UButton label="Cancel" color="neutral" variant="outline" @click="isDeleteModalOpen = false" />
                            <UButton label="Delete" color="error" @click="handleDelete" />
                        </div>
                    </template>
                </UCard>
            </template>
       </UModal>

    </template>
  </UDashboardPanel>
</template>
