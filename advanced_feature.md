# 📋 HRIS Apps - Dokumentasi Lengkap

**Human Resource Information System (HRIS) Application**

> Aplikasi manajemen SDM terintegrasi dengan backend Laravel 11 + Filament Admin Panel dan mobile app Flutter.

---

## 📑 Daftar Isi

1. [Ringkasan Proyek](#1-ringkasan-proyek)
2. [Arsitektur Sistem](#2-arsitektur-sistem)
3. [Fitur Backend (Laravel)](#3-fitur-backend-laravel)
4. [Fitur Frontend Mobile (Flutter)](#4-fitur-frontend-mobile-flutter)
5. [API Endpoints](#5-api-endpoints)
6. [Skema Database & Relasi](#6-skema-database--relasi)
7. [Modul Filament Admin Panel](#7-modul-filament-admin-panel)
8. [Keamanan & Autentikasi](#8-keamanan--autentikasi)
9. [Integrasi Perangkat (ADMS/iClock)](#9-integrasi-perangkat-admsiclock)
10. [Performance Optimization](#10-performance-optimization)
11. [Queue System](#11-queue-system)
12. [Load Test Plan (k6)](#12-load-test-plan-k6)
13. [Advanced Attendance System](#13-advanced-attendance-system)
14. [Payroll Locking & Adjustment System](#14-payroll-locking--adjustment-system)
15. [Leave & Attendance Synchronization](#15-leave--attendance-synchronization)
16. [RBAC & Data Boundary Access](#16-rbac--data-boundary-access) ⭐ NEW


---

## 1. Ringkasan Proyek

HRIS Apps adalah aplikasi manajemen sumber daya manusia yang komprehensif, terdiri dari:

| Komponen | Teknologi | Deskripsi |
|----------|-----------|-----------|
| **Backend API** | Laravel 11 | REST API untuk mobile app |
| **Admin Panel** | Filament 3 | Dashboard manajemen HR |
| **Mobile App** | Flutter | Aplikasi absensi & cuti karyawan |
| **Database** | MySQL | Penyimpanan data terintegrasi |
| **Device Integration** | ADMS Protocol | Integrasi mesin absensi ZKTeco |

---

## 2. Arsitektur Sistem

```
┌─────────────────────────────────────────────────────────────────┐
│                        HRIS APPS SYSTEM                        │
├─────────────────────────────────────────────────────────────────┤
│                                                                 │
│  ┌──────────────┐    ┌──────────────┐    ┌──────────────────┐  │
│  │   Flutter    │    │   Filament   │    │   ZKTeco iClock  │  │
│  │  Mobile App  │    │ Admin Panel  │    │      Devices     │  │
│  └──────┬───────┘    └──────┬───────┘    └────────┬─────────┘  │
│         │                   │                      │            │
│         │ PASETO Auth       │ Web Session          │ ADMS       │
│         │                   │                      │ Protocol   │
│         ▼                   ▼                      ▼            │
│  ┌──────────────────────────────────────────────────────────┐  │
│  │                     Laravel 11 Backend                    │  │
│  │  ┌────────────┐  ┌──────────────┐  ┌──────────────────┐  │  │
│  │  │  REST API  │  │   Filament   │  │  ADMS Controller │  │  │
│  │  │ Controller │  │  Resources   │  │    (Device IO)   │  │  │
│  │  └────────────┘  └──────────────┘  └──────────────────┘  │  │
│  │                          │                                 │  │
│  │                    ┌─────┴─────┐                          │  │
│  │                    │  Eloquent │                          │  │
│  │                    │   Models  │                          │  │
│  │                    └─────┬─────┘                          │  │
│  └──────────────────────────┼───────────────────────────────┘  │
│                             ▼                                   │
│                    ┌────────────────┐                          │
│                    │   MySQL/DB     │                          │
│                    │   Database     │                          │
│                    └────────────────┘                          │
│                                                                 │
└─────────────────────────────────────────────────────────────────┘
```

---

## 3. Fitur Backend (Laravel)

### 3.1 Modul Utama

| Modul | Deskripsi | Model Utama |
|-------|-----------|-------------|
| **Organization** | Manajemen struktur organisasi | `OrganizationUnit`, `Department` |
| **Employee** | Data karyawan lengkap | `Employee`, `EmployeeFamily`, `EmployeeHistory` |
| **Position** | Manajemen jabatan & level | `Position` |
| **Attendance** | Kehadiran & absensi | `Attendance`, `Schedule`, `Shift` |
| **Leave Management** | Manajemen cuti | `LeaveRequest`, `LeaveType`, `LeaveBalance` |
| **Payroll** | Penggajian karyawan | `PayrollRun`, `PayrollItem`, `Payslip` |
| **Service Charge** | Distribusi service charge | `ServiceChargePoint`, `ServiceChargeRule` |
| **Training** | Program pelatihan | `TrainingProgram`, `TrainingEnrollment` |
| **Performance** | Review kinerja | `PerformanceReview` |
| **Documents** | Manajemen dokumen | `Document` |
| **Device Management** | Integrasi mesin absensi | `Device`, `DeviceCommand`, `BioTemplate` |
| **User & Roles** | Manajemen akses | `User`, `Role`, `Permission` |
| **Audit Log** | Pencatatan aktivitas | `AuditLog` |

### 3.2 Services

#### PasetoService
Service untuk autentikasi menggunakan PASETO v4.local token:

```php
// Fungsi utama:
- generateToken($user, $request)      // Generate token dengan security context
- verifyToken($token)                 // Verifikasi dan parse token
- verifySecurityContext($claims, $request)  // Verifikasi IP & User-Agent
- createSecureCookie($token)          // Buat cookie HttpOnly, Secure, SameSite
- refreshToken($token, $request)      // Refresh token
- getUserIdFromToken($token)          // Ekstrak user ID dari token
```

**Fitur Keamanan:**
- ✅ IP Address Locking
- ✅ User-Agent Fingerprinting
- ✅ HttpOnly Cookies
- ✅ Secure (HTTPS only)
- ✅ SameSite Protection

---

## 4. Fitur Frontend Mobile (Flutter)

### 4.1 Struktur Aplikasi

```
md-hris-apps/lib/
├── app/
│   ├── data/           # Data layer
│   │   ├── model/      # Data models (response)
│   │   ├── repository/ # Repository implementations
│   │   └── source/     # API services (Retrofit)
│   ├── module/         # Domain layer
│   │   ├── entity/     # Business entities (Freezed)
│   │   ├── repository/ # Repository interfaces
│   │   └── use_case/   # Use cases
│   └── presentation/   # UI layer
│       ├── home/               # Dashboard utama
│       ├── login/              # Halaman login
│       ├── face_recognition/   # Validasi wajah
│       ├── map/                # Lokasi & submit absensi
│       ├── leave/              # Pengajuan cuti
│       ├── detail_attendance/  # Detail kehadiran
│       ├── notification/       # Notifikasi
│       └── profile/            # Profil user
├── core/               # Core utilities
│   ├── theme/          # App themes
│   ├── di/             # Dependency injection
│   ├── widget/         # Reusable widgets
│   ├── helper/         # Helper functions
│   └── constant/       # Constants
└── main.dart           # Entry point
```

### 4.2 Fitur Mobile App

| Fitur | Screen | Deskripsi |
|-------|--------|-----------|
| **Login** | `LoginScreen` | Autentikasi dengan PASETO token |
| **Dashboard** | `HomeScreen` | Statistik kehadiran, menu navigasi |
| **Absensi (Check-In/Out)** | `FaceRecognitionScreen` → `MapScreen` | Validasi wajah + GPS location |
| **Riwayat Kehadiran** | `DetailAttendanceScreen` | Lihat kehadiran per bulan |
| **Pengajuan Cuti** | `LeaveScreen` | Submit permohonan cuti |
| **Notifikasi** | `NotificationScreen` | Push notifications |
| **Profil** | `ProfileScreen` | Informasi karyawan |

### 4.3 Entities (Domain Models)

```dart
// attendance.dart
class Attendance {
  String? startTime;    // Clock in time
  String? endTime;      // Clock out time
  String? date;         // Tanggal kehadiran
}

// schedule.dart
class Schedule {
  Department department;  // Lokasi kerja
  Shift shift;           // Jam kerja
  bool isWfa;            // Work From Anywhere
  bool isBanned;         // Status banned
}

// leave.dart
class Leave {
  String startDate;
  String endDate;
  String reason;
  String status;
}

// notification.dart
class AppNotification {
  String title;
  String body;
  String? readAt;
  DateTime createdAt;
}
```

### 4.4 Use Cases

```dart
// Attendance Use Cases
- attendance_get_today       // Ambil kehadiran hari ini
- attendance_get_this_month  // Ambil kehadiran bulan ini
- attendance_get_by_month_year  // Ambil kehadiran per bulan/tahun
- attendance_send            // Kirim data kehadiran

// Auth Use Cases
- auth_login                 // Login user

// Leave Use Cases
- leave_send                 // Kirim pengajuan cuti

// Schedule Use Cases
- schedule_get               // Ambil jadwal kerja
- schedule_banned            // Set banned status

// Notification Use Cases
- notification_get           // Ambil notifikasi
- notification_mark_read     // Tandai sudah dibaca
- notification_unread_count  // Hitung belum dibaca

// Photo Use Cases
- photo_get_bytes            // Ambil foto profil
```

### 4.5 API Services

```dart
// AttendanceApiService
@GET("/get-attendance-today")
@GET("/get-schedule")
@GET("/authorized-locations")
@POST("/store-attendance")
@GET("/get-attendance-by-month-year/{month}/{year}")
@POST("/banned")

// AuthApiService
@POST("/login")
@POST("/refresh")
@GET("/user")
@POST("/logout")

// LeaveApiService
@GET("/leaves")
@POST("/leaves")

// NotificationApiService
@GET("/notifications")
@POST("/notifications/{id}/read")
@GET("/notifications/unread-count")

// ScheduleApiService
@GET("/get-schedule")
@POST("/banned")
```

---

## 5. API Endpoints

### 5.1 Authentication Endpoints

| Method | Endpoint | Auth | Deskripsi |
|--------|----------|------|-----------|
| `POST` | `/api/login` | ❌ | Login & generate PASETO token |
| `POST` | `/api/verify` | ❌ | Verifikasi token validity |
| `GET` | `/api/user` | ✅ | Get authenticated user data |
| `POST` | `/api/refresh` | ✅ | Refresh token |
| `POST` | `/api/logout` | ✅ | Logout & invalidate cookie |
| `POST` | `/api/update-fcm-token` | ✅ | Update FCM token untuk push notification |
| `GET` | `/api/notifications` | ✅ | Get user notifications |

### 5.2 Employee Endpoints

| Method | Endpoint | Auth | Deskripsi |
|--------|----------|------|-----------|
| `GET` | `/api/profile` | ✅ | Get employee profile dengan managed departments |
| `GET` | `/api/managed-departments` | ✅ | Get departments yang dikelola (untuk manager) |
| `GET` | `/api/departments/{id}/employees` | ✅ | Get karyawan di department tertentu |

### 5.3 Attendance Endpoints

| Method | Endpoint | Auth | Deskripsi |
|--------|----------|------|-----------|
| `GET` | `/api/get-attendance-today` | ✅ | Get kehadiran hari ini & bulan ini |
| `GET` | `/api/get-schedule` | ✅ | Get jadwal kerja user |
| `GET` | `/api/authorized-locations` | ✅ | Get lokasi yang diizinkan untuk absensi |
| `POST` | `/api/store-attendance` | ✅ | Submit clock in/out dengan GPS & foto (**Idempotent**) |
| `GET` | `/api/get-attendance-by-month-year/{month}/{year}` | ✅ | Get riwayat kehadiran |
| `POST` | `/api/banned` | ✅ | Set status banned pada schedule |
| `GET` | `/api/get-photo` | ✅ | Get foto profil |

#### Store Attendance (Idempotent)

**Request Body:**
```json
{
  "latitude": -6.2088,
  "longitude": 106.8456,
  "photo": "base64_encoded_image", // Optional
  "request_id": "550e8400-e29b-41d4-a716-446655440000"  // Required UUID
}
```

**Idempotency Features:**
- `request_id` (UUID) **wajib** untuk mencegah duplikasi
- Jika request dengan `request_id` yang sama dikirim ulang, server mengembalikan response asli
- Database memiliki unique constraint `(employee_id, date)` untuk mencegah race condition
- Retry otomatis dari Flutter aman karena idempotency

**Response (Success):**
```json
{
  "success": true,
  "message": "Attendance recorded successfully.",
  "data": {
    "id": 123,
    "start_time": "09:00:00",
    "end_time": null,
    "date": "2025-12-30",
    "status": "present",
    "action": "clock_in",
    "request_id": "550e8400-e29b-41d4-a716-446655440000"
  }
}
```

**Response (Duplicate Request):**
```json
{
  "success": true,
  "message": "Attendance already recorded (duplicate request).",
  "data": {
    "id": 123,
    "is_duplicate": true,
    "original_request_id": "550e8400-e29b-41d4-a716-446655440000"
  }
}
```

### 5.4 Leave Endpoints

| Method | Endpoint | Auth | Deskripsi |
|--------|----------|------|-----------|
| `GET` | `/api/leaves` | ✅ | Get daftar pengajuan cuti |
| `POST` | `/api/leaves` | ✅ | Submit pengajuan cuti baru |

### 5.5 Device Integration (ADMS) Endpoints

| Method | Endpoint | Auth | Deskripsi |
|--------|----------|------|-----------|
| `ANY` | `/iclock/registry` | ❌ | Device registration/handshake |
| `ANY` | `/iclock/cdata` | ❌ | Push attendance data dari device |
| `ANY` | `/iclock/getrequest` | ❌ | Device request pending commands |
| `ANY` | `/iclock/devicecmd` | ❌ | Device command feedback |
| `ANY` | `/iclock/ping` | ❌ | Device heartbeat |

---

## 6. Skema Database & Relasi

### 6.1 Entity Relationship Diagram (ERD)

```
┌─────────────────────────────────────────────────────────────────────────────┐
│                            CORE HR STRUCTURE                                │
├─────────────────────────────────────────────────────────────────────────────┤
│                                                                             │
│  ┌─────────────────┐         ┌─────────────────┐                           │
│  │ organization_   │ 1───* ──│   departments   │                           │
│  │     units       │         │                 │                           │
│  │─────────────────│         │─────────────────│                           │
│  │ id              │         │ id              │                           │
│  │ name            │         │ name            │                           │
│  │ type            │         │ description     │                           │
│  │ parent_id (FK)  │         │ organization_   │                           │
│  │ meta            │         │   unit_id (FK)  │                           │
│  └─────────────────┘         │ head_id (FK)────┼──┐                        │
│                              │ latitude        │  │                        │
│                              │ longitude       │  │                        │
│                              │ radius          │  │                        │
│                              └────────┬────────┘  │                        │
│                                       │           │                        │
│                                    1  │           │                        │
│                                       │           │                        │
│                                       ▼  *        │                        │
│                              ┌─────────────────┐  │                        │
│                              │    positions    │  │                        │
│                              │─────────────────│  │                        │
│                              │ id              │  │                        │
│                              │ title           │  │                        │
│                              │ description     │  │                        │
│                              │ base_salary     │  │                        │
│                              │ level           │  │                        │
│                              │ department_id   │  │                        │
│                              └────────┬────────┘  │                        │
│                                       │           │                        │
│                                    1  │           │                        │
│                                       ▼  *        ▼                        │
│                              ┌─────────────────┐                           │
│                              │   employees     │                           │
│                              │─────────────────│                           │
│                              │ id              │◄──────────────────┐       │
│                              │ nik             │                   │       │
│                              │ first_name      │                   │       │
│                              │ last_name       │                   │       │
│                              │ date_of_birth   │                   │       │
│                              │ gender          │                   │       │
│                              │ hire_date       │                   │       │
│                              │ employment_     │                   │       │
│                              │   status        │                   │       │
│                              │ position_id(FK) │                   │       │
│                              │ supervisor_id   │───────────────────┘       │
│                              │   (FK self)     │                           │
│                              │ custom_fields   │                           │
│                              └─────────────────┘                           │
│                                                                             │
└─────────────────────────────────────────────────────────────────────────────┘

┌─────────────────────────────────────────────────────────────────────────────┐
│                          USER & ACCESS CONTROL                              │
├─────────────────────────────────────────────────────────────────────────────┤
│                                                                             │
│  ┌─────────────────┐         ┌─────────────────┐    ┌─────────────────┐    │
│  │     users       │ *───1 ──│     roles       │*──*│   permissions   │    │
│  │─────────────────│         │─────────────────│    │─────────────────│    │
│  │ id              │         │ id              │    │ id              │    │
│  │ name            │         │ name            │    │ name            │    │
│  │ email           │         │ description     │    │ description     │    │
│  │ password        │         └─────────────────┘    └─────────────────┘    │
│  │ is_active       │                  │                      │             │
│  │ last_login      │                  │                      │             │
│  │ employee_id(FK) │                  ▼                      ▼             │
│  │ role_id (FK)    │──────────────────┴──────────────────────┘             │
│  │ fcm_token       │                                                        │
│  └─────────────────┘              role_permissions                          │
│                                   (pivot table)                             │
│                                                                             │
└─────────────────────────────────────────────────────────────────────────────┘

┌─────────────────────────────────────────────────────────────────────────────┐
│                            ATTENDANCE SYSTEM                                │
├─────────────────────────────────────────────────────────────────────────────┤
│                                                                             │
│  ┌─────────────────┐    ┌─────────────────┐    ┌─────────────────┐         │
│  │    schedules    │    │     shifts      │    │   attendances   │         │
│  │─────────────────│    │─────────────────│    │─────────────────│         │
│  │ id              │    │ id              │    │ id              │         │
│  │ user_id (FK)    │ *──│ name            │    │ employee_id(FK) │         │
│  │ shift_id (FK)───│──1 │ start_time      │    │ date            │         │
│  │ department_id   │    │ end_time        │    │ clock_in        │         │
│  │   (FK)          │    └─────────────────┘    │ clock_out       │         │
│  │ is_wfa          │                           │ status          │         │
│  │ is_banned       │                           │ lat/lng         │         │
│  └─────────────────┘                           │ photo_path      │         │
│                                                │ clock_in_method │         │
│                                                │ clock_out_method│         │
│                                                └─────────────────┘         │
│                                                                             │
└─────────────────────────────────────────────────────────────────────────────┘

┌─────────────────────────────────────────────────────────────────────────────┐
│                            LEAVE MANAGEMENT                                 │
├─────────────────────────────────────────────────────────────────────────────┤
│                                                                             │
│  ┌─────────────────┐    ┌─────────────────┐    ┌─────────────────┐         │
│  │  leave_types    │    │ leave_requests  │    │ leave_balances  │         │
│  │─────────────────│    │─────────────────│    │─────────────────│         │
│  │ id              │    │ id              │    │ id              │         │
│  │ name            │ 1──│ start_date      │    │ year            │         │
│  │ default_days    │──* │ end_date        │    │ balance         │         │
│  │ requires_       │    │ total_days      │    │ initial_balance │         │
│  │   document      │    │ status          │    │ employee_id(FK) │         │
│  └─────────────────┘    │ reason          │    │ leave_type_id   │         │
│                         │ employee_id(FK) │    │   (FK)          │         │
│                         │ leave_type_id   │    └─────────────────┘         │
│                         │   (FK)          │                                 │
│                         │ approved_by(FK) │                                 │
│                         │ attachment      │                                 │
│                         └─────────────────┘                                 │
│                                                                             │
└─────────────────────────────────────────────────────────────────────────────┘

┌─────────────────────────────────────────────────────────────────────────────┐
│                            PAYROLL SYSTEM                                   │
├─────────────────────────────────────────────────────────────────────────────┤
│                                                                             │
│  ┌─────────────────┐         ┌─────────────────┐    ┌─────────────────┐    │
│  │  payroll_runs   │ 1───* ──│ payroll_items   │1──1│    payslips     │    │
│  │─────────────────│         │─────────────────│    │─────────────────│    │
│  │ id              │         │ id              │    │ id              │    │
│  │ name            │         │ payroll_run_id  │    │ payroll_item_id │    │
│  │ period_start    │         │   (FK)          │    │   (FK)          │    │
│  │ period_end      │         │ employee_id(FK) │    │ slip_number     │    │
│  │ pay_date        │         │ basic_salary    │    │ gross_pay       │    │
│  │ status          │         │ allowances...   │    │ total_deductions│    │
│  │ total_employees │         │ deductions...   │    │ net_pay         │    │
│  │ total_gross     │         │ service_charge  │    │ status          │    │
│  │ total_deductions│         │ gross_pay       │    │ pdf_path        │    │
│  │ total_net_pay   │         │ total_deductions│    └─────────────────┘    │
│  │ service_charge_ │         │ net_pay         │                            │
│  │   pool          │         │ working_days    │                            │
│  │ service_charge_ │         │ present_days    │                            │
│  │   enabled       │         │ absent_days     │                            │
│  └─────────────────┘         │ components      │                            │
│                              └────────┬────────┘                            │
│                                       │                                     │
│                                    1  │                                     │
│                                       ▼  *                                  │
│                              ┌─────────────────┐                            │
│                              │   payroll_      │                            │
│                              │  adjustments    │                            │
│                              │─────────────────│                            │
│                              │ id              │                            │
│                              │ payroll_item_id │                            │
│                              │ adjusted_by     │                            │
│                              │ component       │                            │
│                              │ old_value       │                            │
│                              │ new_value       │                            │
│                              │ reason          │                            │
│                              └─────────────────┘                            │
│                                                                             │
└─────────────────────────────────────────────────────────────────────────────┘

┌─────────────────────────────────────────────────────────────────────────────┐
│                          SERVICE CHARGE SYSTEM                              │
├─────────────────────────────────────────────────────────────────────────────┤
│                                                                             │
│  ┌─────────────────────────┐    ┌─────────────────────────┐                │
│  │  service_charge_points  │    │  service_charge_rules   │                │
│  │─────────────────────────│    │─────────────────────────│                │
│  │ id                      │    │ id                      │                │
│  │ position_id (FK)        │    │ name                    │                │
│  │ position_level          │    │ rule_type               │                │
│  │ points                  │    │ criteria (JSON)         │                │
│  │ is_eligible             │    │ points                  │                │
│  │ notes                   │    │ is_active               │                │
│  └─────────────────────────┘    │ priority                │                │
│                                 └─────────────────────────┘                │
│                                                                             │
│  Default Points:                                                            │
│  ├── Director    : 5.00 (Not Eligible)                                     │
│  ├── Manager     : 3.00                                                    │
│  ├── Supervisor  : 2.00                                                    │
│  ├── Staff       : 1.00                                                    │
│  ├── Daily Worker: 0.50                                                    │
│  └── Trainee     : 0.25                                                    │
│                                                                             │
└─────────────────────────────────────────────────────────────────────────────┘

┌─────────────────────────────────────────────────────────────────────────────┐
│                           DEVICE MANAGEMENT                                 │
├─────────────────────────────────────────────────────────────────────────────┤
│                                                                             │
│  ┌─────────────────┐         ┌─────────────────┐    ┌─────────────────┐    │
│  │    devices      │ 1───* ──│ device_commands │    │  bio_templates  │    │
│  │─────────────────│         │─────────────────│    │─────────────────│    │
│  │ id              │         │ id              │    │ id              │    │
│  │ sn (unique)     │         │ device_sn (FK)  │    │ employee_id(FK) │    │
│  │ ip_address      │         │ content         │    │ template_index  │    │
│  │ alias           │         │ commit_time     │    │ template_data   │    │
│  │ terminal_name   │         │ trans_time      │    │ template_type   │    │
│  │ fw_ver          │         │ return_value    │    │ device_sn (FK)  │    │
│  │ state           │         └─────────────────┘    │ sync_status     │    │
│  │ last_activity   │                                └─────────────────┘    │
│  │ options (JSON)  │                                                        │
│  │ department_id   │                                                        │
│  │ user_count      │                                                        │
│  │ fp_count        │                                                        │
│  │ face_count      │                                                        │
│  │ transaction_    │                                                        │
│  │   count         │                                                        │
│  └─────────────────┘                                                        │
│                                                                             │
│  Device Configuration (stored in options):                                  │
│  ├── heartbeat: 60 (seconds)                                               │
│  ├── sync_interval: 300 (seconds)                                          │
│  └── transfer_mode: 'realtime' | 'batch'                                   │
│                                                                             │
└─────────────────────────────────────────────────────────────────────────────┘

┌─────────────────────────────────────────────────────────────────────────────┐
│                          OTHER HR TABLES                                    │
├─────────────────────────────────────────────────────────────────────────────┤
│                                                                             │
│  ┌─────────────────┐    ┌─────────────────┐    ┌─────────────────┐         │
│  │employee_families│    │employee_histories│   │   documents     │         │
│  │─────────────────│    │─────────────────│    │─────────────────│         │
│  │ id              │    │ id              │    │ id              │         │
│  │ name            │    │ effective_date  │    │ type            │         │
│  │ relation        │    │ change_type     │    │ file_path       │         │
│  │ date_of_birth   │    │ old_value       │    │ uploaded_at     │         │
│  │ employee_id(FK) │    │ new_value       │    │ employee_id(FK) │         │
│  └─────────────────┘    │ reason          │    │ uploaded_by(FK) │         │
│                         │ changed_by (FK) │    └─────────────────┘         │
│                         │ employee_id(FK) │                                 │
│                         └─────────────────┘                                 │
│                                                                             │
│  ┌─────────────────┐    ┌─────────────────┐    ┌─────────────────┐         │
│  │training_programs│    │training_        │    │ performance_    │         │
│  │─────────────────│    │  enrollments    │    │    reviews      │         │
│  │ id              │    │─────────────────│    │─────────────────│         │
│  │ title           │ 1──│ id              │    │ id              │         │
│  │ description     │──* │ status          │    │ review_period   │         │
│  │ start_date      │    │ certificate_url │    │ rating          │         │
│  │ end_date        │    │ employee_id(FK) │    │ comments        │         │
│  │ location        │    │ training_id(FK) │    │ employee_id(FK) │         │
│  └─────────────────┘    └─────────────────┘    │ reviewer_id(FK) │         │
│                                                │ kpi_scores(JSON)│         │
│                                                └─────────────────┘         │
│                                                                             │
│  ┌─────────────────┐    ┌─────────────────┐                                │
│  │   audit_logs    │    │   payrolls      │ (Legacy/Simple Payroll)        │
│  │─────────────────│    │─────────────────│                                │
│  │ id              │    │ id              │                                │
│  │ event_time      │    │ period_start    │                                │
│  │ event_type      │    │ period_end      │                                │
│  │ module          │    │ basic_salary    │                                │
│  │ description     │    │ allowances...   │                                │
│  │ ip_address      │    │ deductions...   │                                │
│  │ user_agent      │    │ net_salary      │                                │
│  │ user_id (FK)    │    │ status          │                                │
│  │ properties(JSON)│    │ employee_id(FK) │                                │
│  │ is_from_device  │    │ approved_by(FK) │                                │
│  └─────────────────┘    └─────────────────┘                                │
│                                                                             │
└─────────────────────────────────────────────────────────────────────────────┘

┌─────────────────────────────────────────────────────────────────────────────┐
│                        PIVOT/JUNCTION TABLES                                │
├─────────────────────────────────────────────────────────────────────────────┤
│                                                                             │
│  ┌─────────────────────┐    ┌─────────────────────┐                        │
│  │   role_permissions  │    │ position_department │                        │
│  │─────────────────────│    │─────────────────────│                        │
│  │ role_id (FK, PK)    │    │ position_id (FK)    │                        │
│  │ permission_id (FK,  │    │ department_id (FK)  │                        │
│  │   PK)               │    │ is_active           │                        │
│  └─────────────────────┘    │ timestamps          │                        │
│                             └─────────────────────┘                        │
│                                                                             │
│  Digunakan untuk:                                                           │
│  - Posisi yang mengelola beberapa department (mis: Area Manager)           │
│                                                                             │
└─────────────────────────────────────────────────────────────────────────────┘
```

### 6.2 Daftar Tabel Database

| No | Tabel | Deskripsi | Relasi Utama |
|----|-------|-----------|--------------|
| 1 | `organization_units` | Unit organisasi (Area/Region/Branch) | Self-referencing (parent_id) |
| 2 | `departments` | Departemen | → organization_units, → employees (head) |
| 3 | `positions` | Jabatan/Posisi | → departments |
| 4 | `employees` | Data karyawan | → positions, → employees (supervisor) |
| 5 | `users` | User login | → employees, → roles |
| 6 | `roles` | Role/Peran | ↔ permissions |
| 7 | `permissions` | Permission | ↔ roles |
| 8 | `role_permissions` | Pivot role-permission | → roles, → permissions |
| 9 | `schedules` | Jadwal kerja | → users, → shifts, → departments |
| 10 | `shifts` | Jam kerja | - |
| 11 | `attendances` | Data kehadiran | → employees |
| 12 | `leave_types` | Jenis cuti | - |
| 13 | `leave_requests` | Pengajuan cuti | → employees, → leave_types |
| 14 | `leave_balances` | Saldo cuti | → employees, → leave_types |
| 15 | `payroll_runs` | Periode payroll | → organization_units, → departments |
| 16 | `payroll_items` | Item payroll per karyawan | → payroll_runs, → employees |
| 17 | `payslips` | Slip gaji | → payroll_items, → employees |
| 18 | `payroll_adjustments` | Adjustment log | → payroll_items, → users |
| 19 | `payrolls` | Payroll legacy/simple | → employees, → users |
| 20 | `service_charge_points` | Poin service charge | → positions |
| 21 | `service_charge_rules` | Rule distribusi SC | - |
| 22 | `performance_reviews` | Review kinerja | → employees (2x) |
| 23 | `training_programs` | Program pelatihan | - |
| 24 | `training_enrollments` | Enrollment training | → employees, → training_programs |
| 25 | `employee_families` | Data keluarga | → employees |
| 26 | `employee_histories` | Riwayat perubahan | → employees, → users |
| 27 | `documents` | Dokumen karyawan | → employees, → users |
| 28 | `devices` | Mesin absensi | → departments |
| 29 | `device_commands` | Command ke device | → devices |
| 30 | `bio_templates` | Template biometrik | → employees, → devices |
| 31 | `audit_logs` | Log aktivitas | → users |
| 32 | `position_department` | Pivot position-department | → positions, → departments |

---

## 7. Modul Filament Admin Panel

### 7.1 Resources (CRUD Management)

| Resource | Model | Aksi | Deskripsi |
|----------|-------|------|-----------|
| **AttendanceResource** | Attendance | CRUD, View | Manajemen kehadiran |
| **AuditLogResource** | AuditLog | View | Log aktivitas sistem |
| **DepartmentResource** | Department | CRUD, Map Picker | Manajemen departemen + lokasi GPS |
| **DeviceResource** | Device | CRUD, Actions | Manajemen mesin absensi |
| **DeviceCommandResource** | DeviceCommand | CRUD | Command ke device |
| **DocumentResource** | Document | CRUD, Upload | Manajemen dokumen |
| **EmployeeResource** | Employee | CRUD | Data karyawan lengkap |
| **EmployeeFamilyResource** | EmployeeFamily | CRUD | Data keluarga karyawan |
| **EmployeeHistoryResource** | EmployeeHistory | View | Riwayat perubahan data |
| **LeaveBalanceResource** | LeaveBalance | CRUD | Saldo cuti karyawan |
| **LeaveRequestResource** | LeaveRequest | CRUD, Approve | Pengajuan cuti |
| **LeaveTypeResource** | LeaveType | CRUD | Jenis cuti |
| **OrganizationUnitResource** | OrganizationUnit | CRUD | Unit organisasi |
| **PayrollResource** | Payroll | CRUD | Payroll simpel/legacy |
| **PayrollRunResource** | PayrollRun | CRUD, Calculate | Payroll batch |
| **PayslipResource** | Payslip | View, PDF | Slip gaji |
| **PerformanceReviewResource** | PerformanceReview | CRUD | Review kinerja |
| **PermissionResource** | Permission | CRUD | Permission system |
| **PositionResource** | Position | CRUD | Jabatan |
| **RoleResource** | Role | CRUD, Matrix | Role permission |
| **ScheduleResource** | Schedule | CRUD | Jadwal kerja |
| **ServiceChargePointResource** | ServiceChargePoint | CRUD | Poin service charge |
| **ShiftResource** | Shift | CRUD | Jam kerja |
| **TrainingEnrollmentResource** | TrainingEnrollment | CRUD | Enrollment training |
| **TrainingProgramResource** | TrainingProgram | CRUD | Program training |
| **UserResource** | User | CRUD | User management |

### 7.2 Device Actions

Model `Device` memiliki fungsi-fungsi untuk kontrol mesin absensi:

```php
// Device Control Methods
$device->sendCommand($command);     // Kirim command ke device
$device->syncTime();                // Sinkronisasi waktu device
$device->restart();                 // Restart device
$device->clearAttendanceLogs();     // Hapus log attendance
$device->requestInfo();             // Request info device
$device->applyConfiguration();      // Terapkan konfigurasi

// Configuration Methods
$device->setConfiguration([
    'heartbeat' => 60,
    'sync_interval' => 300,
    'transfer_mode' => 'realtime'
]);
```

---

## 8. Keamanan & Autentikasi

### 8.1 PASETO Authentication

Aplikasi menggunakan **PASETO v4.local** (Platform-Agnostic SEcurity TOkens) menggantikan JWT/Sanctum:

| Fitur | Implementasi |
|-------|--------------|
| **Token Type** | v4.local (symmetric encryption) |
| **Key** | 256-bit symmetric key (PASETO_SYMMETRIC_KEY) |
| **Expiration** | Configurable (default 24 jam) |
| **Claims** | user_id, email, name, ip_address, user_agent_hash |

### 8.2 Security Features

```php
// Token Security Context:
1. IP Address Lock       - Token terikat ke IP asal (WEB ONLY)
   - Web clients: Enforced (logout jika IP berubah)
   - Mobile clients: Disabled (log only, tidak logout)
2. User-Agent Check      - Token terikat ke browser/app
3. HttpOnly Cookie       - Tidak bisa diakses JavaScript
4. Secure Flag           - Hanya HTTPS
5. SameSite Protection   - CSRF protection
6. Client Type Detection - Via header X-Client atau User-Agent pattern
```

### 8.3 Configuration (config/paseto.php)

```php
return [
    'symmetric_key' => env('PASETO_SYMMETRIC_KEY'),
    'expiration' => 1440, // menit (24 jam)
    'issuer' => env('APP_NAME'),
    
    'cookie' => [
        'name' => 'paseto_token',
        'path' => '/',
        'domain' => null,
        'secure' => true,
        'http_only' => true,
        'same_site' => 'lax',
    ],
    
    // IP Lock - Differentiated by client type
    'ip_lock' => [
        'enabled' => true,           // Global fallback
        'enabled_web' => true,       // Web clients: IP-locked
        'enabled_mobile' => false,   // Mobile: NO IP-lock (prevents logout on network change)
        'exempt_ips' => [],
    ],
    
    // Client Type Detection
    'client_detection' => [
        'header_name' => 'X-Client',  // Header: 'mobile' | 'web'
        'mobile_ua_patterns' => [     // User-Agent pattern matching
            'Mobile', 'Android', 'iPhone', 'iPad', 'Flutter', 'Dart'
        ],
    ],
    
    'user_agent_check' => [
        'enabled' => true,
        'use_hash' => true,
    ],
];
```

> **⚠️ Mobile IP Lock Relaxation:**  
> Mobile clients (Flutter app) tidak di-IP lock karena IP berubah saat user berpindah jaringan (WiFi ↔ 4G).  
> Deteksi client menggunakan header `X-Client: mobile` atau pattern User-Agent (Flutter, Android, iPhone, dll).

### 8.4 Token Strategy (Cookie vs Bearer)

Sistem membedakan strategi penyimpanan token antara Web dan Mobile:

| Client | Auth Method | Response | Notes |
|--------|-------------|----------|-------|
| **Web** | Cookie (HttpOnly) | Login response + cookie | Cookie otomatis dikirim browser |
| **Mobile** | Bearer Header | Login response only | App simpan token secara manual |

**Middleware `auth.paseto` mendukung keduanya:**
```php
// Priority 1: Authorization Header (Mobile/API)
Authorization: Bearer <paseto_token>

// Priority 2: HttpOnly Cookie (Web/Browser)  
Cookie: paseto_token=<encrypted_cookie>
```

**Flutter App Implementation:**
```dart
// Simpan token setelah login
final token = loginResponse['data']['access_token'];
await secureStorage.write(key: 'access_token', value: token);

// Kirim dengan setiap request
headers['Authorization'] = 'Bearer $token';
headers['X-Client'] = 'mobile'; // Opsional, untuk explicit detection
```

### 8.5 Middleware

| Middleware | Path | Deskripsi |
|------------|------|-----------|
| `auth.paseto` | API routes | Verifikasi PASETO token (Cookie atau Bearer) |
| `auth.adms` | ADMS routes | SN validation, IP whitelist, HMAC signature |
| `throttle:adms` | ADMS routes | Rate limiting (60 req/min per device) |
| `web` | Admin panel | Laravel session auth |

---

## 9. Integrasi Perangkat (ADMS/iClock)

### 9.1 ADMS Security

Endpoint ADMS (`/iclock/*`) dilindungi dengan multiple layer security:

| Layer | Deskripsi | Konfigurasi |
|-------|-----------|-------------|
| **SN Validation** | Device harus terdaftar di tabel `devices` | Wajib |
| **Active Check** | Device `is_active = true` | Default true |
| **IP Whitelist** | Optional, jika `allowed_ips` diset | Opsional |
| **HMAC Signature** | Optional, jika `secret_key` diset | Opsional |
| **Rate Limiting** | 60 requests/menit per device | Default |

**Setup Device Security:**
```php
// Generate secret key untuk device
$device = Device::where('sn', 'DEVICE001')->first();
$secretKey = $device->generateSecretKey();

// Set IP whitelist
$device->addAllowedIp('192.168.1.100');
$device->addAllowedIp('10.0.0.0/24'); // CIDR support

// Disable device temporarily
$device->update(['is_active' => false]);
```

**Device Request dengan Signature (jika secret_key diset):**
```
GET /iclock/cdata?SN=DEVICE001&table=ATTLOG
Header: X-ADMS-Sign: <hmac_sha256_signature>
```

**Rejected Request Logging:**
Semua rejected request dicatat ke tabel `audit_logs` dengan `event_type = 'ADMS_AUTH_FAILED'`.

### 9.2 ZKTeco ADMS Protocol
Backend mendukung protokol ADMS (Autonomous Device Management System) untuk integrasi dengan mesin absensi ZKTeco.

### 9.3 Communication Flow

```
┌─────────────────┐                    ┌─────────────────┐
│   ZKTeco Device │                    │  Laravel Server │
│                 │                    │                 │
├─────────────────┤                    ├─────────────────┤
│                 │                    │                 │
│  1. STARTUP     │─── /iclock/cdata ──▶│  Registry       │
│                 │     (registry)     │  (Device init)  │
│                 │                    │                 │
│  2. HEARTBEAT   │─── /iclock/cdata ──▶│  Update status  │
│     (periodic)  │     (push data)    │  + store logs   │
│                 │                    │                 │
│  3. ATTLOG      │─── /iclock/cdata ──▶│  Bulk Insert    │
│     (bulk data) │     (table=ATTLOG) │  + Queue Job    │
│                 │                    │                 │
│  4. POLL CMD    │── /iclock/getreq ──▶│  Return pending │
│                 │                    │  commands       │
│                 │                    │                 │
│  5. CMD RESULT  │─ /iclock/devicecmd ▶│  Update command │
│                 │                    │  status         │
│                 │                    │                 │
└─────────────────┘                    └─────────────────┘
```

### 9.4 High-Performance Ingestion Strategy

Untuk menangani ribuan log per menit dari banyak device secara bersamaan, sistem menggunakan strategi **Bulk Insert + Async Processing**:

1. **Ingestion Phase (Synchronous - Cepat)**
   - Device mengirim `ATTLOG` (bisa ratusan baris).
   - Controller menggunakan `AdmsIngestionService`.
   - Data diparsing dan di-insert ke tabel staging `raw_device_logs` menggunakan `INSERT IGNORE` (bulk).
   - Deduplikasi otomatis terjadi di database level berkat Unique Index: `(device_sn, pin, event_time, event_type)`.
   - Response "OK" dikirim ke device dalam < 500ms.

2. **Processing Phase (Asynchronous - Queue)**
   - Setelah insert, job `ProcessDeviceLogs` didispatch ke queue `device-logs`.
   - Job ini mengambil data dari `raw_device_logs` (status: pending).
   - Menormalisasi data: lookup employee, update `attendances` table (check-in/out logic).
   - Update status menjadi `processed`.

**Keuntungan:**
- **Zero Timeout**: Device tidak pernah timeout menunggu proses PHP yang berat.
- **Data Integrity**: Deduplikasi menjamin tidak ada double entry.
- **Scalability**: Bisa handle ratusan device sekaligus tanpa locking tabel utama.

---

## 10. Performance Optimization

Optimisasi yang diterapkan untuk memastikan sistem tetap responsif saat beban tinggi (peak hours):

### 10.1 Database Indexes
Index performance ditambahkan pada kolom yang sering di-query (`2025_12_30_014500_add_performance_indexes.php`):
- `attendances`: `(employee_id, date)`, `(clock_in)`, `(clock_out)`
- `schedules`: `(user_id, date)`, `(department_id)`
- `notifications`: `(notifiable_type, notifiable_id, read_at)`

### 10.2 Caching Strategy
Menggunakan cache untuk mengurangi beban database pada endpoint read-heavy:
- `GET /api/get-schedule`: Cache 3 menit (TTL 180s) per user.
- `GET /api/get-attendance-today`: Cache 30 detik.
- **Invalidation**: Cache otomatis dihapus saat user melakukan clock-in/out.

### 10.3 Async Photo Processing
Upload foto absensi tidak lagi memblokir response API:
1. API menerima foto → simpan ke temp disk → response 200 OK.
2. Queue Job `ProcessAttendancePhoto` berjalan di background:
   - Resize & Compress image.
   - Buat thumbnail.
   - Upload ke Object Storage (MinIO/S3).
   - Update record database.

---

## 11. Queue System

Sistem menggunakan Laravel Queue untuk memisahkan proses berat dari user interaction.

| Queue Name | Job Class | Fungsi | Prioritas |
|------------|-----------|--------|-----------|
| `payroll` | `CalculatePayroll` | Menghitung gaji karyawan (batch processing) | High |
| `payslips` | `GeneratePayslips` | Generate PDF slip gaji | Medium |
| `attendance-photos` | `ProcessAttendancePhoto` | Kompres & upload foto absensi | Medium |
| `notifications` | `SendPushNotification` | Kirim FCM push notification | Low |
| `device-logs` | `ProcessDeviceLogs` | Normalisasi data mesin absensi | Low |

### 11.1 Payroll Workflow
Proses payroll yang berat (ribuan karyawan) dipecah menjadi batch kecil via queue:
1. **Calculate**: Admin klik "Calculate" → Job didispatch → Admin panel tidak freeze.
2. **Finalize**: Admin memverifikasi dan mengunci payroll run.
3. **Generate PDF**: PDF slip gaji digenerate di background.
4. **Publish**: Notifikasi dikirim ke HP karyawan secara async.

---

## 12. Load Test Plan (k6)

Untuk memvalidasi performa sebelum produksi, gunakan script k6: `tests/load/peak-attendance.js`.

**Skenario Peak Attendance (Morning Rush):**
- **Virtual Users**: 100 concurrent users.
- **Durasi**: 15 menit.
- **Distribusi Traffic**:
  - 60% `GET /api/get-schedule`
  - 20% `GET /api/get-attendance-today`
  - 20% `POST /api/store-attendance` (dengan payload foto 20-50KB)

**Target Metrik:**
- Error Rate: < 1%
- Response Time (p95):
  - GET: < 400ms
  - POST: < 1500ms

**Cara Menjalankan:**
```bash
k6 run tests/load/peak-attendance.js
```

---

## 13. Advanced Attendance System

Sistem absensi telah diperbarui dengan fitur-fitur canggih untuk menangani kasus-kasus nyata di lapangan.

### 13.1 Cross-Day Shift Support (Shift Malam)

**Masalah**: Shift malam (22:00–06:00) menyebabkan clock-out jatuh di hari berikutnya, mengacaukan perhitungan kehadiran.

**Solusi**: Kolom `work_date` pada tabel `attendances` untuk menentukan tanggal kerja logis, terlepas dari tanggal kalender.

| Kolom | Tipe | Deskripsi |
|-------|------|-----------|
| `date` | date | Tanggal kalender (saat clock-in) |
| `work_date` | date | Tanggal kerja logis (untuk shift malam = yesterday) |

**Logika Penentuan Work Date:**
```php
// Shift cross-day: start_time > end_time (misal 22:00 > 06:00)
if ($shiftStart > $shiftEnd) {
    // Jika saat ini masih dalam "morning tail" (sampai 4 jam setelah shift end)
    $cutoff = Carbon::createFromFormat('H:i:s', $shiftEnd)->addHours(4);
    if ($currentTime <= $cutoff) {
        $workDate = Carbon::yesterday(); // Clock-out pagi = shift kemarin
    }
}
```

**Impact:**
- ✅ Satu shift = satu record attendance
- ✅ Clock-out jam 03:00 tetap dihitung ke shift kemarin malam
- ✅ Payroll calculation akurat untuk lembur malam

### 13.2 Raw Events vs Final Records (Dual Table Architecture)

**Masalah**: Data mentah dari device/mobile tercampur dengan record final, menyulitkan audit dan debugging.

**Solusi**: Pisahkan `attendance_events` (raw taps) dari `attendances` (final record).

```
┌─────────────────────────────────────────────────────────────────────────┐
│                        ATTENDANCE DATA FLOW                             │
├─────────────────────────────────────────────────────────────────────────┤
│                                                                         │
│   ┌──────────────┐         ┌──────────────────┐         ┌────────────┐ │
│   │   Mobile     │         │                  │         │            │ │
│   │   App        │────────▶│  attendance_     │────────▶│attendances │ │
│   └──────────────┘         │  events          │         │ (FINAL)    │ │
│                            │  (RAW TAPS)      │         │            │ │
│   ┌──────────────┐         │                  │         │ • clock_in │ │
│   │   ZKTeco     │────────▶│ • event_time     │  sync   │ • clock_out│ │
│   │   Device     │         │ • event_type     │────────▶│ • status   │ │
│   └──────────────┘         │ • source         │         │ • work_date│ │
│                            │ • dedup_key      │         │            │ │
│                            └──────────────────┘         └────────────┘ │
│                                                                         │
└─────────────────────────────────────────────────────────────────────────┘
```

**Tabel `attendance_events`:**

| Kolom | Tipe | Deskripsi |
|-------|------|-----------|
| `employee_id` | FK | Referensi karyawan |
| `source` | string | `mobile`, `device`, `manual` |
| `event_type` | string | `clock_in`, `clock_out` |
| `event_time` | datetime | Waktu kejadian |
| `latitude/longitude` | float | Koordinat GPS (mobile) |
| `device_sn` | string | Serial number device (device) |
| `dedup_key` | string | Unique key untuk deduplikasi |
| `is_processed` | boolean | Status sinkronisasi |
| `attendance_id` | FK | Link ke record final |

**Service Layer: `AttendanceService`**
```php
// Unified entry point untuk semua sumber
$service = new AttendanceService();
$result = $service->createEvent([
    'employee_id' => 123,
    'source' => 'mobile',
    'event_type' => 'clock_in',
    'event_time' => now(),
    'latitude' => -6.2088,
    'longitude' => 106.8456,
]);

// Otomatis:
// 1. Create AttendanceEvent
// 2. Calculate work_date (handle cross-day)
// 3. Sync to final Attendance record
```

### 13.3 Manual Correction & Approval Flow

**Masalah**: Karyawan lupa absen, device error, atau GPS glitch memerlukan koreksi manual.

**Solusi**: Tabel `attendance_corrections` dengan workflow approval.

```
┌─────────────────────────────────────────────────────────────────────────┐
│                     CORRECTION APPROVAL FLOW                            │
├─────────────────────────────────────────────────────────────────────────┤
│                                                                         │
│   ┌──────────────┐         ┌─────────────┐         ┌────────────────┐  │
│   │   Employee   │         │   Manager   │         │     System     │  │
│   └──────┬───────┘         └──────┬──────┘         └───────┬────────┘  │
│          │                        │                        │           │
│          │ 1. Submit Request      │                        │           │
│          │─────────────────────▶  │                        │           │
│          │                        │                        │           │
│          │                        │ 2. Review & Approve    │           │
│          │                        │───────────────────────▶│           │
│          │                        │                        │           │
│          │                        │                        │ 3. Update │
│          │                        │                        │ Attendance│
│          │                        │                        │           │
│          │                        │                        │ 4. Log to │
│          │                        │                        │ audit_logs│
│          │                        │                        │           │
│          │                        │          ┌─────────────┴─────────┐ │
│          │                        │          │ If payroll LOCKED:    │ │
│          │                        │          │ Create PayrollAdj     │ │
│          │                        │          │ for next period       │ │
│          │                        │          └───────────────────────┘ │
│                                                                         │
└─────────────────────────────────────────────────────────────────────────┘
```

**Tabel `attendance_corrections`:**

| Kolom | Tipe | Deskripsi |
|-------|------|-----------|
| `employee_id` | FK | Karyawan yang mengajukan |
| `work_date` | date | Tanggal yang dikoreksi |
| `requested_in` | time | Waktu clock-in yang diminta |
| `requested_out` | time | Waktu clock-out yang diminta |
| `reason` | string | Alasan koreksi |
| `attachment` | string | Bukti pendukung |
| `status` | enum | `pending`, `approved`, `rejected` |
| `approved_by` | FK | Manager yang approve |
| `approved_at` | datetime | Waktu approval |
| `rejection_note` | text | Catatan penolakan |

**API Endpoints:**
```
POST /api/attendance-corrections     → Submit request (Employee)
PUT  /api/attendance-corrections/{id}/status → Approve/Reject (Manager)
```

---

## 14. Payroll Locking & Adjustment System

### 14.1 Payroll Status Flow

```
┌─────────────────────────────────────────────────────────────────────────┐
│                      PAYROLL RUN STATUS FLOW                            │
├─────────────────────────────────────────────────────────────────────────┤
│                                                                         │
│   ┌────────┐     ┌────────────┐     ┌────────┐     ┌────────┐          │
│   │ DRAFT  │────▶│ CALCULATED │────▶│ LOCKED │────▶│  PAID  │          │
│   └────────┘     └────────────┘     └────────┘     └────────┘          │
│       │               │                  │              │              │
│       │               │                  │              │              │
│       ▼               ▼                  ▼              ▼              │
│   • Create run    • Calculate      • No more edits  • Disbursement   │
│   • Add employees   payroll items  • Snapshot frozen  complete       │
│   • Set period    • Apply pending  • locked_at set  • Final status   │
│                     adjustments                                        │
│                                                                         │
└─────────────────────────────────────────────────────────────────────────┘
```

**Status Enum:**
- `draft` - Baru dibuat, bisa diedit
- `calculated` - Sudah dihitung, siap review
- `locked` - Dikunci, tidak bisa diubah
- `paid` - Sudah dibayarkan
- `cancelled` - Dibatalkan

### 14.2 Snapshot Immutability

Setelah status `locked`, data di `payroll_items` menjadi **immutable** (tidak bisa diubah):

| Kolom Snapshot | Deskripsi |
|---------------|-----------|
| `present_days` | Jumlah hari hadir |
| `absent_days` | Jumlah hari absen |
| `on_leave_days` | Jumlah hari cuti |
| `gross_pay` | Total pendapatan kotor |
| `total_deductions` | Total potongan |
| `net_pay` | Gaji bersih |

### 14.3 Post-Lock Adjustment

**Masalah**: Koreksi absensi setelah payroll sudah locked tidak boleh mengubah slip gaji lama.

**Solusi**: Buat adjustment untuk periode payroll berikutnya.

```php
// Di AttendanceCorrectionController::updateStatus()
if ($status === 'approved') {
    // Check apakah periode sudah locked
    $payrollService = new PayrollService();
    $isLocked = $payrollService->isPeriodLocked($correction->work_date);
    
    if ($isLocked) {
        // Buat adjustment untuk next payroll
        $payrollService->createAdjustment([
            'employee_id' => $correction->employee_id,
            'reference_type' => AttendanceCorrection::class,
            'reference_id' => $correction->id,
            'type' => 'addition', // atau 'deduction'
            'amount' => $calculatedAmount,
            'description' => 'Koreksi absensi ' . $correction->work_date,
        ]);
    }
}
```

**Tabel `payroll_adjustments` (New Schema):**

| Kolom | Tipe | Deskripsi |
|-------|------|-----------|
| `employee_id` | FK | Karyawan |
| `reference_type` | string | Model sumber (polymorphic) |
| `reference_id` | int | ID record sumber |
| `payroll_run_id` | FK | Target payroll (null = pending) |
| `type` | string | `addition` / `deduction` |
| `amount` | decimal | Nominal |
| `description` | string | Keterangan |
| `status` | enum | `pending`, `processed`, `cancelled` |
| `processed_at` | datetime | Waktu diproses |

### 14.4 Adjustment Processing in Payroll

Pending adjustments otomatis diproses saat menghitung payroll baru:

```php
// Di CalculatePayroll job
$adjustments = PayrollAdjustment::where('employee_id', $employee->id)
    ->where('status', 'pending')
    ->get();

foreach ($adjustments as $adj) {
    if ($adj->type === 'addition') {
        $grossPay += $adj->amount;
    } else {
        $totalDeductions += $adj->amount;
    }
    
    $adj->update([
        'status' => 'processed',
        'payroll_run_id' => $payrollRun->id,
        'processed_at' => now(),
    ]);
}
```

---

## 15. Leave & Attendance Synchronization

### 15.1 Auto-Sync pada Approval

**Masalah**: Cuti di-approve tapi attendance tetap dianggap absent.

**Solusi**: Observer pattern untuk otomatis sync saat leave approved.

```
┌─────────────────────────────────────────────────────────────────────────┐
│                    LEAVE → ATTENDANCE SYNC                              │
├─────────────────────────────────────────────────────────────────────────┤
│                                                                         │
│   ┌────────────────┐                       ┌────────────────────────┐  │
│   │ LeaveRequest   │  status = approved   │    attendances         │  │
│   │                │──────────────────────▶│                        │  │
│   │ start: 2025-01 │                       │ 2025-01-02: on_leave   │  │
│   │ end:   2025-01 │  LeaveRequestObserver │ 2025-01-03: on_leave   │  │
│   │                │        updates        │ 2025-01-04: on_leave   │  │
│   └────────────────┘                       │ 2025-01-05: on_leave   │  │
│                                            └────────────────────────┘  │
│                                                                         │
└─────────────────────────────────────────────────────────────────────────┘
```

**Observer: `LeaveRequestObserver`**
```php
// Registered via PHP 8 Attribute
#[ObservedBy([LeaveRequestObserver::class])]
class LeaveRequest extends Model { ... }

// Observer Methods:
- created()   → Sync jika status = approved
- updated()   → Sync jika status changed TO approved
              → Revert jika status changed FROM approved
- deleted()   → Revert attendance records
```

**Attendance Status Priority:**
```
on_leave > absent > present
```
- Leave **mengalahkan** absent (approved leave = tidak kena penalty)
- Leave **tidak menggantikan** present jika ada clock data

### 15.2 Tabel Relationship

**Kolom baru di `attendances`:**

| Kolom | Tipe | Deskripsi |
|-------|------|-----------|
| `leave_request_id` | FK (nullable) | Link ke leave yang meng-override |

**Relationship:**
```php
// Attendance Model
public function leaveRequest()
{
    return $this->belongsTo(LeaveRequest::class);
}

// LeaveRequest Model
public function attendances()
{
    return $this->hasMany(Attendance::class);
}
```

### 15.3 Impact on Payroll

Pada perhitungan payroll, `on_leave` tidak dihitung sebagai absent:

```php
// CalculatePayroll::getAttendanceData()
return [
    'working_days' => $workingDays,
    'present_days' => $attendances->whereIn('status', ['present', 'late'])->count(),
    'absent_days' => $attendances->where('status', 'absent')->count(), // On_leave excluded!
    'on_leave_days' => $attendances->where('status', 'on_leave')->count(),
    'late_count' => $attendances->where('status', 'late')->count(),
];

// Absence deduction ONLY applies to true absents
$absenceDeduction = $attendance['absent_days'] * $dailyRate; // on_leave = Rp 0
```

---

## 16. RBAC & Data Boundary Access ⭐ NEW

### 16.1 Overview

Sistem RBAC (Role-Based Access Control) yang ditingkatkan dengan **Data Boundary Access** untuk memastikan:

| Requirement | Implementasi |
|-------------|--------------|
| **Manager tidak bisa lihat payroll/attendance department lain** | ✅ Data scope filtering pada policy & Filament resources |
| **HR bisa audit siapa akses data apa** | ✅ DataAccessLog model dengan Filament admin page |

### 16.2 Data Scope Levels

Setiap role memiliki `data_scope` yang menentukan batas akses data:

| Scope | Deskripsi | Contoh Role |
|-------|-----------|-------------|
| `all` | Akses ke semua data di organisasi | Super Admin, HR Manager |
| `managed_departments` | Akses ke department yang dikelola (via `position_department`) | Manager, Area Supervisor |
| `own_department` | Akses ke department sendiri saja | Department Head |
| `self` | Hanya akses data pribadi | Employee |

### 16.3 Database Schema

```sql
-- Roles table dengan data_scope
ALTER TABLE roles ADD COLUMN data_scope ENUM('all', 'managed_departments', 'own_department', 'self') 
    DEFAULT 'self' 
    COMMENT 'Defines the data access boundary for this role';

-- Data Access Logs untuk audit trail
CREATE TABLE data_access_logs (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    user_id BIGINT NOT NULL,
    model_type VARCHAR(100),        -- e.g., 'App\Models\Attendance'
    model_id BIGINT NULL,           -- ID of accessed record
    action VARCHAR(50),             -- view, view_any, create, update, delete
    scope_applied VARCHAR(50),      -- data scope yang diterapkan
    department_ids JSON,            -- Department yang diakses
    context JSON,                   -- Additional context (granted, filters)
    ip_address VARCHAR(45),
    user_agent VARCHAR(500),
    accessed_at TIMESTAMP,
    
    INDEX idx_model_action (model_type, action),
    INDEX idx_user_accessed (user_id, accessed_at)
);
```

### 16.4 Architecture

```
┌─────────────────────────────────────────────────────────────────────────────┐
│                          DATA ACCESS FLOW                                   │
├─────────────────────────────────────────────────────────────────────────────┤
│                                                                             │
│  ┌──────────────┐    ┌──────────────────┐    ┌─────────────────────────┐   │
│  │   User       │    │   DataAccess     │    │   ScopedHrisPolicy      │   │
│  │   Request    │───▶│   Service        │───▶│   (Permission + Scope)  │   │
│  └──────────────┘    └────────┬─────────┘    └────────────┬────────────┘   │
│                               │                           │                 │
│                               │                           ▼                 │
│                    ┌──────────▼──────────┐    ┌─────────────────────────┐  │
│                    │  Resolve Scope      │    │   Check Permission      │  │
│                    │  from User->Role    │    │   (hasPermission)       │  │
│                    └──────────┬──────────┘    └────────────┬────────────┘  │
│                               │                            │                │
│                               ▼                            ▼                │
│                    ┌────────────────────┐     ┌────────────────────────┐   │
│                    │ Get Accessible     │     │ Check Data Boundary    │   │
│                    │ Employee/Dept IDs  │     │ (canAccessEmployee)    │   │
│                    └────────┬───────────┘     └───────────┬────────────┘   │
│                             │                             │                 │
│                             ▼                             ▼                 │
│                    ┌─────────────────────────────────────────┐             │
│                    │        Apply Query Filter               │             │
│                    │  (Filament: getEloquentQuery)           │             │
│                    └─────────────────────────────────────────┘             │
│                                        │                                    │
│                                        ▼                                    │
│                             ┌──────────────────┐                           │
│                             │  DataAccessLog   │                           │
│                             │  (Audit Trail)   │                           │
│                             └──────────────────┘                           │
│                                                                             │
└─────────────────────────────────────────────────────────────────────────────┘
```

### 16.5 Implementation Details

#### DataAccessService

```php
// app/Services/DataAccessService.php

// Resolve user's accessible employees
$dataAccess = DataAccessService::for($user);

// Check scope
$dataAccess->hasAllAccess();              // true for HR
$dataAccess->hasManagedDepartmentsAccess(); // true for Manager+

// Get accessible IDs
$dataAccess->getAccessibleEmployeeIds();  // Collection of employee IDs
$dataAccess->getAccessibleDepartmentIds(); // Collection of department IDs

// Apply query filters
$dataAccess->scopeAttendances($query);    // Filter by employee access
$dataAccess->scopePayrollItems($query);   // Filter by employee access
$dataAccess->scopeDepartments($query);    // Filter by department access

// Check specific access
$dataAccess->canAccessEmployee($employeeId);  // bool
$dataAccess->canAccessDepartment($deptId);    // bool
```

#### Policy Implementation

```php
// app/Policies/AttendancePolicy.php

class AttendancePolicy extends ScopedHrisPolicy
{
    protected ?string $modelName = 'attendances';

    // Data boundary check (override from ScopedHrisPolicy)
    protected function checkModelBoundary(DataAccessService $dataAccess, Model $model): bool
    {
        /** @var Attendance $model */
        return $model->employee_id 
            ? $dataAccess->canAccessEmployee($model->employee_id)
            : false;
    }
}
```

#### Filament Resource Filter

```php
// Trait HasDataScopeFilter for Filament Resources

class AttendanceResource extends Resource
{
    use HasDataScopeFilter;

    protected static function applyModelSpecificFilter(
        Builder $query, 
        DataAccessService $dataAccess, 
        string $modelClass
    ): Builder {
        return $dataAccess->scopeAttendances($query);
    }
}
```

### 16.6 Role Configuration

Contoh konfigurasi scope untuk role:

| Role | data_scope | Akses Data |
|------|------------|------------|
| Super Admin | `all` | Semua employee, semua department |
| HR Manager | `all` | Semua employee, semua department |
| Area Manager | `managed_departments` | Employee di department yang dikelola |
| Department Head | `own_department` | Employee di department sendiri |
| Supervisor | `managed_departments` | Employee di department yang dikelola |
| Employee | `self` | Hanya data pribadi |

### 16.7 Managed Departments

Manager mendapatkan akses ke department melalui pivot table `position_department`:

```sql
-- Contoh: Area Manager mengelola 3 department
INSERT INTO position_department (position_id, department_id, is_active) VALUES
    (5, 10, true),  -- Department Kitchen
    (5, 11, true),  -- Department F&B
    (5, 12, true);  -- Department Housekeeping
```

Karyawan dengan position_id = 5 akan bisa akses data dari department 10, 11, dan 12.

### 16.8 Audit Trail

HR dapat mengaudit siapa akses data apa melalui **Log Akses Data** di Filament:

**Filament Path:** `/hris/data-access-logs`

| Kolom | Deskripsi |
|-------|-----------|
| User | User yang mengakses |
| Model | Tipe data yang diakses (Attendance, PayrollItem, dll) |
| Action | Aksi (view, create, update, delete) |
| Scope | Scope yang diterapkan |
| Granted | Apakah akses diberikan |
| IP Address | Alamat IP |
| Waktu | Timestamp akses |

**Filter yang tersedia:**
- By User
- By Action (view, create, update, delete)
- By Scope (all, managed_departments, own_department, self)
- By Date Range
- Denied Only (hanya akses yang ditolak)

### 16.9 New Files

| File | Deskripsi |
|------|-----------|
| `app/Enums/DataScope.php` | Enum untuk data scope levels |
| `app/Services/DataAccessService.php` | Service untuk scope calculation |
| `app/Models/DataAccessLog.php` | Model untuk audit log |
| `app/Policies/ScopedHrisPolicy.php` | Base policy dengan boundary check |
| `app/Filament/Traits/HasDataScopeFilter.php` | Trait untuk Filament resources |
| `app/Filament/Hris/Resources/DataAccessLogs/` | Filament resource untuk audit |

### 16.10 Updated Policies

Policy yang di-update dengan data boundary check:

| Policy | Data Boundary |
|--------|---------------|
| `AttendancePolicy` | Filter by `employee_id` access |
| `PayrollItemPolicy` | Filter by `employee_id` access |
| `PayrollRunPolicy` | Filter by `department_id` / `organization_unit_id` |
| `PayslipPolicy` | Filter by associated employee |
| `EmployeePolicy` | Direct employee access check |
| `LeaveRequestPolicy` | Filter by `employee_id` access |

### 16.11 Updated Filament Resources

Resources yang mengimplementasikan `HasDataScopeFilter`:

| Resource | Filter Method |
|----------|--------------|
| `AttendanceResource` | `scopeAttendances()` |
| `EmployeeResource` | `scopeEmployees()` |
| `PayrollResource` | `scopeByEmployee()` |
| `PayrollRunResource` | Custom department/org unit filter |
| `LeaveRequestResource` | `scopeLeaveRequests()` |

### 16.12 Acceptance Checklist

| Requirement | Status | Implementation |
|-------------|--------|----------------|
| ✅ Manager tidak bisa lihat payroll department lain | DONE | `PayrollPolicy` + `PayrollResource.HasDataScopeFilter` |
| ✅ Manager tidak bisa lihat attendance department lain | DONE | `AttendancePolicy` + `AttendanceResource.HasDataScopeFilter` |
| ✅ HR bisa audit siapa akses data apa | DONE | `DataAccessLog` + `DataAccessLogResource` |
| ✅ Definisi scope per role | DONE | `roles.data_scope` column |
| ✅ Position-based department management | DONE | `position_department` pivot |

---

## 📝 Catatan Tambahan

### Environment Variables Baru

```env
# Object Storage (MinIO/S3)
MINIO_ENDPOINT=http://127.0.0.1:9000
MINIO_ACCESS_KEY=minioadmin
MINIO_SECRET_KEY=minioadmin
MINIO_BUCKET=hris-attendance

# FCM (Push Notifications)
FCM_SERVER_KEY=your-server-key
FCM_SENDER_ID=your-sender-id

# Queue
QUEUE_CONNECTION=database
```

### New Database Tables (Session Update)

| Tabel | Deskripsi |
|-------|-----------|
| `attendance_events` | Raw attendance taps dari mobile/device |
| `attendance_corrections` | Pengajuan koreksi absensi |
| `payroll_adjustments` | Adjustment untuk payroll berikutnya |

### New Services

| Service | Location | Fungsi |
|---------|----------|--------|
| `AttendanceService` | `app/Services/AttendanceService.php` | Unified event processing |
| `PayrollService` | `app/Services/PayrollService.php` | Lock check, adjustment creation |
| `DataAccessService` | `app/Services/DataAccessService.php` | Data scope calculation & filtering |

### New Observer

| Observer | Model | Trigger |
|----------|-------|---------|
| `LeaveRequestObserver` | `LeaveRequest` | Auto-sync leave to attendance |

---

**Dokumentasi diperbarui**: 1 Januari 2026  
**Versi**: 1.5.0 (RBAC & Data Boundary, Comprehensive Audit Logging)
