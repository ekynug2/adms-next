// Model types based on backend models
export type DeviceState = 'online' | 'offline' | 'unauthorized'

export interface Device {
    id: number
    sn: string
    alias?: string
    ip_address?: string
    last_activity?: string
    state?: DeviceState
    push_version?: string
    dev_language?: string
    fw_ver?: string
    user_count?: number
    fp_count?: number
    face_count?: number
    transaction_count?: number
    department_id?: number
    department?: Department
    created_at?: string
    updated_at?: string
}

export interface Department {
    id: number
    name: string
    code?: string
    parent_id?: number
    parent?: Department
    children?: Department[]
    devices?: Device[]
    created_at?: string
    updated_at?: string
}

export interface Position {
    id: number
    name: string
    code?: string
    description?: string
    employees?: Employee[]
    created_at?: string
    updated_at?: string
}

export interface Employee {
    id: number
    nik: string
    first_name: string
    last_name?: string
    date_of_birth?: string
    gender?: 'male' | 'female'
    hire_date?: string
    position_id?: number
    device_privilege?: number
    photo_path?: string
    position?: Position
    created_at?: string
    updated_at?: string
}

export interface Attendance {
    id: number
    employee_id: number
    timestamp?: string
    status?: 'check_in' | 'check_out'
    verification_mode?: string
    device_sn?: string
    photo_path?: string
    employee?: Employee
    device?: Device
    created_at?: string
    updated_at?: string
}

export interface DeviceCommand {
    id: number
    device_sn: string
    content: string
    trans_time?: string
    return_value?: string
    device?: Device
    created_at?: string
    updated_at?: string
}

export interface BioTemplate {
    id: number
    employee_nik: string
    type: number
    no: number
    size?: number
    valid?: boolean
    content?: string
    version?: string
    device_sn?: string
    employee?: Employee
    created_at?: string
    updated_at?: string
}

export interface AuditLog {
    id: number
    event_time?: string
    event_type?: string
    module?: string
    description?: string
    ip_address?: string
    user_agent?: string
    is_from_device?: boolean
    device_sn?: string
    properties?: Record<string, any>
    created_at?: string
    updated_at?: string
}

// Dashboard Stats
export interface DashboardStats {
    total_devices: number
    online_devices: number
    total_employees: number
    attendance_today: number
}

// API Response types
export interface ApiResponse<T> {
    data: T
    message?: string
}

export interface PaginatedResponse<T> {
    data: T[]
    total: number
    page: number
    per_page: number
    last_page: number
}
