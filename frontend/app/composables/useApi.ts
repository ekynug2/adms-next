import type { Device, Employee, Department, Position, Attendance, AttendanceSummary, DashboardStats, DeviceCommand, AuditLog } from '~/types/models'

export const useApi = () => {
    const config = useRuntimeConfig()
    const apiBase = config.public.apiBase

    // Generic fetch wrapper
    const apiFetch = async <T>(endpoint: string, options: any = {}) => {
        const authStore = useAuthStore()
        const headers: Record<string, string> = {
            'Content-Type': 'application/json',
            ...options.headers
        }

        if (authStore.token) {
            headers['Authorization'] = `Bearer ${authStore.token}`
        }

        return await $fetch<T>(`${apiBase}${endpoint}`, {
            ...options,
            headers
        })
    }

    // ===== Dashboard =====
    const getDashboardStats = async (): Promise<DashboardStats> => {
        return await apiFetch<DashboardStats>('/dashboard/stats')
    }

    // ===== Devices =====
    const getDevices = async (params?: { page?: number; per_page?: number; search?: string }) => {
        const query = new URLSearchParams()
        if (params?.page) query.set('page', params.page.toString())
        if (params?.per_page) query.set('per_page', params.per_page.toString())
        if (params?.search) query.set('search', params.search)
        return await apiFetch<Device[]>(`/devices?${query.toString()}`)
    }

    const getDevice = async (id: number): Promise<Device> => {
        return await apiFetch<Device>(`/devices/${id}`)
    }

    const createDevice = async (data: Partial<Device>): Promise<Device> => {
        return await apiFetch<Device>('/devices', {
            method: 'POST',
            body: data
        })
    }

    const updateDevice = async (id: number, data: Partial<Device>): Promise<Device> => {
        return await apiFetch<Device>(`/devices/${id}`, {
            method: 'PUT',
            body: data
        })
    }

    const deleteDevice = async (id: number): Promise<void> => {
        return await apiFetch<void>(`/devices/${id}`, {
            method: 'DELETE'
        })
    }

    // ===== Employees =====
    const getEmployees = async (params?: {
        page?: number;
        per_page?: number;
        search?: string;
        with_deleted?: boolean;
        gender?: string;
        position_id?: number | string;
        device_privilege?: number | string;
    }) => {
        const query = new URLSearchParams()
        if (params?.page) query.set('page', params.page.toString())
        if (params?.per_page) query.set('per_page', params.per_page.toString())
        if (params?.search) query.set('search', params.search)
        if (params?.with_deleted) query.set('with_deleted', 'true')
        if (params?.gender) query.set('gender', params.gender)
        if (params?.position_id !== undefined && params?.position_id !== '') query.set('position_id', params.position_id.toString())
        if (params?.device_privilege !== undefined && params?.device_privilege !== '') query.set('device_privilege', params.device_privilege.toString())
        return await apiFetch<Employee[]>(`/employees?${query.toString()}`)
    }

    const getEmployee = async (id: number): Promise<Employee> => {
        return await apiFetch<Employee>(`/employees/${id}`)
    }

    const createEmployee = async (data: Partial<Employee>): Promise<Employee> => {
        return await apiFetch<Employee>('/employees', {
            method: 'POST',
            body: data
        })
    }

    const updateEmployee = async (id: number, data: Partial<Employee>): Promise<Employee> => {
        return await apiFetch<Employee>(`/employees/${id}`, {
            method: 'PUT',
            body: data
        })
    }

    const deleteEmployee = async (id: number): Promise<void> => {
        return await apiFetch<void>(`/employees/${id}`, {
            method: 'DELETE'
        })
    }

    const deleteEmployees = async (ids: number[]): Promise<void> => {
        return await apiFetch<void>('/employees/batch-delete', {
            method: 'POST',
            body: { ids }
        })
    }

    // ===== Departments =====
    const getDepartments = async (params?: { page?: number; per_page?: number; search?: string }) => {
        const query = new URLSearchParams()
        if (params?.page) query.set('page', params.page.toString())
        if (params?.per_page) query.set('per_page', params.per_page.toString())
        if (params?.search) query.set('search', params.search)
        return await apiFetch<Department[]>(`/departments?${query.toString()}`)
    }

    const getDepartment = async (id: number): Promise<Department> => {
        return await apiFetch<Department>(`/departments/${id}`)
    }

    const createDepartment = async (data: Partial<Department>): Promise<Department> => {
        return await apiFetch<Department>('/departments', {
            method: 'POST',
            body: data
        })
    }

    const updateDepartment = async (id: number, data: Partial<Department>): Promise<Department> => {
        return await apiFetch<Department>(`/departments/${id}`, {
            method: 'PUT',
            body: data
        })
    }

    const deleteDepartment = async (id: number): Promise<void> => {
        return await apiFetch<void>(`/departments/${id}`, {
            method: 'DELETE'
        })
    }

    const deleteDepartments = async (ids: number[]): Promise<void> => {
        return await apiFetch<void>('/departments/batch-delete', {
            method: 'POST',
            body: { ids }
        })
    }

    // ===== Positions =====
    const getPositions = async (params?: { page?: number; per_page?: number; search?: string }) => {
        const query = new URLSearchParams()
        if (params?.page) query.set('page', params.page.toString())
        if (params?.per_page) query.set('per_page', params.per_page.toString())
        if (params?.search) query.set('search', params.search)
        return await apiFetch<Position[]>(`/positions?${query.toString()}`)
    }

    const getPosition = async (id: number): Promise<Position> => {
        return await apiFetch<Position>(`/positions/${id}`)
    }

    const createPosition = async (data: Partial<Position>): Promise<Position> => {
        return await apiFetch<Position>('/positions', {
            method: 'POST',
            body: data
        })
    }

    const updatePosition = async (id: number, data: Partial<Position>): Promise<Position> => {
        return await apiFetch<Position>(`/positions/${id}`, {
            method: 'PUT',
            body: data
        })
    }

    const deletePosition = async (id: number): Promise<void> => {
        return await apiFetch<void>(`/positions/${id}`, {
            method: 'DELETE'
        })
    }

    const deletePositions = async (ids: number[]): Promise<void> => {
        return await apiFetch<void>('/positions/batch-delete', {
            method: 'POST',
            body: { ids }
        })
    }

    // ===== Attendance =====
    const getAttendances = async (params?: {
        page?: number
        per_page?: number
        search?: string
        date_from?: string
        date_to?: string
        employee_id?: number
    }) => {
        const query = new URLSearchParams()
        if (params?.page) query.set('page', params.page.toString())
        if (params?.per_page) query.set('per_page', params.per_page.toString())
        if (params?.search) query.set('search', params.search)
        if (params?.date_from) query.set('date_from', params.date_from)
        if (params?.date_to) query.set('date_to', params.date_to)
        if (params?.employee_id) query.set('employee_id', params.employee_id.toString())
        return await apiFetch<Attendance[]>(`/attendances?${query.toString()}`)
    }

    const getAttendance = async (id: number): Promise<Attendance> => {
        return await apiFetch<Attendance>(`/attendances/${id}`)
    }

    /**
     * Get attendance summaries (grouped by employee + date)
     * Clock-in = MIN(log_time), Clock-out = MAX(log_time) per employee per day
     */
    const getAttendanceSummaries = async (params?: {
        date_from?: string
        date_to?: string
        employee_id?: number
    }): Promise<AttendanceSummary[]> => {
        const query = new URLSearchParams()
        if (params?.date_from) query.set('date_from', params.date_from)
        if (params?.date_to) query.set('date_to', params.date_to)
        if (params?.employee_id) query.set('employee_id', params.employee_id.toString())
        return await apiFetch<AttendanceSummary[]>(`/attendances/summary?${query.toString()}`)
    }

    // ===== Device Commands =====
    const getDeviceCommands = async (params?: { device_sn?: string; status?: 'pending' | 'completed' }) => {
        const query = new URLSearchParams()
        if (params?.device_sn) query.set('device_sn', params.device_sn)
        if (params?.status) query.set('status', params.status)
        return await apiFetch<DeviceCommand[]>(`/device-commands?${query.toString()}`)
    }

    const sendDeviceCommand = async (device_sn: string, content: string): Promise<DeviceCommand> => {
        return await apiFetch<DeviceCommand>('/device-commands', {
            method: 'POST',
            body: { device_sn, content }
        })
    }

    // Batch command for multiple devices
    const sendBatchCommand = async (device_sns: string[], command: string, params?: Record<string, any>): Promise<{ message: string; count: number }> => {
        return await apiFetch<{ message: string; count: number }>('/device-commands/batch', {
            method: 'POST',
            body: { device_sns, command, params }
        })
    }

    // Sync all users to devices
    const syncDevices = async (device_sns: string[]): Promise<{ message: string; count: number }> => {
        return await apiFetch<{ message: string; count: number }>('/device-commands/sync', {
            method: 'POST',
            body: { device_sns }
        })
    }

    // Query attendance logs from devices
    const queryAttLog = async (device_sns: string[], start_time?: string, end_time?: string): Promise<{ message: string; count: number }> => {
        return await apiFetch<{ message: string; count: number }>('/device-commands/query-attlog', {
            method: 'POST',
            body: { device_sns, start_time, end_time }
        })
    }

    // Query attendance photos from devices
    const queryAttPhoto = async (device_sns: string[], start_time?: string, end_time?: string): Promise<{ message: string; count: number }> => {
        return await apiFetch<{ message: string; count: number }>('/device-commands/query-attphoto', {
            method: 'POST',
            body: { device_sns, start_time, end_time }
        })
    }

    // Upload specific employee to device
    const uploadUserToDevice = async (device_sn: string, employee_id: number): Promise<{ message: string; count: number }> => {
        return await apiFetch<{ message: string; count: number }>('/device-commands/upload-user', {
            method: 'POST',
            body: { device_sn, employee_id }
        })
    }

    // Enroll fingerprint remotely
    const enrollFingerprint = async (device_sn: string, pin: string, finger_id?: number, retry_times?: number, overwrite?: number): Promise<DeviceCommand> => {
        return await apiFetch<DeviceCommand>('/device-commands/enroll-fp', {
            method: 'POST',
            body: { device_sn, pin, finger_id, retry_times, overwrite }
        })
    }

    // Verify/proofread attendance logs
    const verifyAttLog = async (device_sns: string[], start_time?: string, end_time?: string): Promise<{ message: string; count: number }> => {
        return await apiFetch<{ message: string; count: number }>('/device-commands/verify-attlog', {
            method: 'POST',
            body: { device_sns, start_time, end_time }
        })
    }

    // Delete executed commands (cleanup)
    const cleanupCommands = async (): Promise<{ message: string; deleted: number }> => {
        return await apiFetch<{ message: string; deleted: number }>('/device-commands/cleanup', {
            method: 'POST'
        })
    }

    // Get file from device
    const getFileFromDevice = async (device_sn: string, file_path: string): Promise<DeviceCommand> => {
        return await apiFetch<DeviceCommand>('/device-commands/get-file', {
            method: 'POST',
            body: { device_sn, file_path }
        })
    }

    // Put file to device
    const putFileToDevice = async (device_sn: string, src_file: string, dest_file: string): Promise<DeviceCommand> => {
        return await apiFetch<DeviceCommand>('/device-commands/put-file', {
            method: 'POST',
            body: { device_sn, src_file, dest_file }
        })
    }

    // ===== Audit Logs =====
    const getAuditLogs = async (params?: {
        page?: number
        per_page?: number
        module?: string
        date_from?: string
        date_to?: string
    }) => {
        const query = new URLSearchParams()
        if (params?.page) query.set('page', params.page.toString())
        if (params?.per_page) query.set('per_page', params.per_page.toString())
        if (params?.module) query.set('module', params.module)
        if (params?.date_from) query.set('date_from', params.date_from)
        if (params?.date_to) query.set('date_to', params.date_to)
        return await apiFetch<AuditLog[]>(`/audit-logs?${query.toString()}`)
    }

    return {
        // Dashboard
        getDashboardStats,
        // Devices
        getDevices,
        getDevice,
        createDevice,
        updateDevice,
        deleteDevice,
        // Employees
        getEmployees,
        getEmployee,
        createEmployee,
        updateEmployee,
        deleteEmployee,
        deleteEmployees,
        // Departments
        getDepartments,
        getDepartment,
        createDepartment,
        updateDepartment,
        deleteDepartment,
        deleteDepartments,
        // Positions
        getPositions,
        getPosition,
        createPosition,
        updatePosition,
        deletePosition,
        deletePositions,
        // Attendance
        getAttendances,
        getAttendance,
        getAttendanceSummaries,
        // Device Commands
        getDeviceCommands,
        sendDeviceCommand,
        sendBatchCommand,
        syncDevices,
        queryAttLog,
        queryAttPhoto,
        uploadUserToDevice,
        enrollFingerprint,
        verifyAttLog,
        cleanupCommands,
        getFileFromDevice,
        putFileToDevice,
        // Audit Logs
        getAuditLogs
    }
}

