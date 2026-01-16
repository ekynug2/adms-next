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
    // ADMS Config
    trans_times?: number       // jumlah transaksi terkirim
    trans_interval?: number    // interval push (detik)
    log_stamp?: number
    op_stamp?: number
    photo_stamp?: number
    timezone?: string
    realtime?: number
    delay?: number
    created_at?: string
    updated_at?: string
}

export interface Department {
    id: number
    name: string
    code?: string
    description?: string
    parent_id?: number
    parent?: Department
    children?: Department[]
    devices?: Device[]
    created_at?: string
    updated_at?: string
}

export interface Position {
    id: number
    name?: string
    title?: string           // new schema uses 'title'
    code?: string
    description?: string
    department_id?: number
    department?: Department
    employees?: Employee[]
    created_at?: string
    updated_at?: string
}

export interface Employee {
    id: number
    nik: string
    first_name: string
    last_name?: string
    is_active?: number
    date_of_birth?: string
    gender?: 'male' | 'female'
    hire_date?: string
    position_id?: number
    supervisor_id?: number
    device_privilege?: number
    photo_path?: string
    position?: Position
    supervisor?: Employee
    created_at?: string
    updated_at?: string
}

/**
 * Raw Attendance Log - setiap punch dari device
 */
export interface Attendance {
    id: number
    employee_id: number
    device_sn: string
    log_time: string           // timestamp dari device (DATETIME)
    status: 'in' | 'out' | 'unknown'
    verify_method?: string     // fp / face / pin / card
    raw_payload?: string       // payload mentah ADMS untuk debug
    employee?: Employee
    device?: Device
    created_at?: string
    updated_at?: string
}

/**
 * Daily Attendance Summary - hasil dari grouping query
 * Menghitung clock_in (MIN) dan clock_out (MAX) per employee per hari
 */
export interface AttendanceSummary {
    employee_id: number
    nik: string
    first_name: string
    last_name?: string
    work_date: string          // YYYY-MM-DD
    clock_in?: string          // MIN(log_time)
    clock_out?: string         // MAX(log_time)
    clock_in_time?: string     // TIME only (HH:MM:SS)
    clock_out_time?: string    // TIME only (HH:MM:SS)
    punch_count: number        // jumlah punch dalam sehari
    employee?: Employee
}

export interface DeviceCommand {
    id: number
    device_sn: string
    content: string
    commit_time?: string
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
