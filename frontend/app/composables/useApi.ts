import type { Device, Employee, Department, Position, Attendance, DashboardStats, DeviceCommand, AuditLog } from '~/types/models'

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
    const getEmployees = async (params?: { page?: number; per_page?: number; search?: string }) => {
        const query = new URLSearchParams()
        if (params?.page) query.set('page', params.page.toString())
        if (params?.per_page) query.set('per_page', params.per_page.toString())
        if (params?.search) query.set('search', params.search)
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
        // Departments
        getDepartments,
        getDepartment,
        createDepartment,
        updateDepartment,
        deleteDepartment,
        // Positions
        getPositions,
        getPosition,
        createPosition,
        updatePosition,
        deletePosition,
        // Attendance
        getAttendances,
        getAttendance,
        // Device Commands
        getDeviceCommands,
        sendDeviceCommand,
        // Audit Logs
        getAuditLogs
    }
}
