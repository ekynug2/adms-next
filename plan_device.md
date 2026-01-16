✅ Minimal ADMS ZKTeco Schema (MariaDB 10.6)

SET NAMES utf8mb4;
SET time_zone = '+00:00';

DROP TABLE IF EXISTS attendances;
DROP TABLE IF EXISTS device_commands;
DROP TABLE IF EXISTS devices;
DROP TABLE IF EXISTS employees;
DROP TABLE IF EXISTS positions;
DROP TABLE IF EXISTS departments;

-- =========================
-- DEPARTMENTS
-- =========================
CREATE TABLE departments (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(255) NOT NULL,
  description TEXT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT current_timestamp(),
  updated_at TIMESTAMP NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (id),
  UNIQUE KEY uq_departments_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =========================
-- POSITIONS
-- =========================
CREATE TABLE positions (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  title VARCHAR(255) NOT NULL,
  department_id BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT current_timestamp(),
  updated_at TIMESTAMP NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (id),
  KEY idx_positions_department_id (department_id),
  CONSTRAINT fk_positions_department
    FOREIGN KEY (department_id) REFERENCES departments(id)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =========================
-- EMPLOYEES
-- nik = PIN di device ZKTeco
-- =========================
CREATE TABLE employees (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  nik VARCHAR(50) NOT NULL,
  first_name VARCHAR(100) NOT NULL,
  last_name VARCHAR(100) NULL,
  position_id BIGINT UNSIGNED NOT NULL,
  supervisor_id BIGINT UNSIGNED NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT current_timestamp(),
  updated_at TIMESTAMP NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (id),
  UNIQUE KEY uq_employees_nik (nik),
  KEY idx_employees_position_id (position_id),
  KEY idx_employees_supervisor_id (supervisor_id),
  CONSTRAINT fk_employees_position
    FOREIGN KEY (position_id) REFERENCES positions(id),
  CONSTRAINT fk_employees_supervisor
    FOREIGN KEY (supervisor_id) REFERENCES employees(id)
    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =========================
-- DEVICES (ADMS)
-- =========================
CREATE TABLE devices (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,

  sn VARCHAR(50) NOT NULL,                -- Serial Number ZKTeco
  alias VARCHAR(255) NULL,
  ip_address VARCHAR(50) NULL,

  last_activity DATETIME NULL,
  state INT NOT NULL DEFAULT 1,

  push_version VARCHAR(50) NULL,
  dev_language VARCHAR(50) NULL,
  fw_ver VARCHAR(50) NULL,

  user_count INT NOT NULL DEFAULT 0,
  fp_count INT NOT NULL DEFAULT 0,
  face_count INT NOT NULL DEFAULT 0,
  transaction_count INT NOT NULL DEFAULT 0,

  department_id BIGINT UNSIGNED NULL,

  -- ADMS specific
  trans_times INT NOT NULL DEFAULT 0,     -- jumlah transaksi terkirim
  trans_interval INT NOT NULL DEFAULT 60, -- interval push (detik)

  log_stamp INT UNSIGNED NULL,
  op_stamp INT UNSIGNED NULL,
  photo_stamp INT UNSIGNED NULL,

  timezone VARCHAR(50) NULL,
  realtime TINYINT(1) NOT NULL DEFAULT 1,
  delay INT NOT NULL DEFAULT 0,

  created_at TIMESTAMP NOT NULL DEFAULT current_timestamp(),
  updated_at TIMESTAMP NOT NULL DEFAULT current_timestamp()
             ON UPDATE current_timestamp(),

  PRIMARY KEY (id),
  UNIQUE KEY uq_devices_sn (sn),
  KEY idx_devices_department_id (department_id),

  CONSTRAINT fk_devices_department
    FOREIGN KEY (department_id) REFERENCES departments(id)
    ON DELETE SET NULL
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;
  
-- =========================
-- DEVICE COMMAND QUEUE (ADMS)
-- =========================
CREATE TABLE device_commands (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  device_sn VARCHAR(50) NOT NULL,
  content TEXT NOT NULL,              -- command mentah ADMS
  commit_time DATETIME NOT NULL DEFAULT current_timestamp(),
  trans_time DATETIME NULL,
  return_value VARCHAR(255) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT current_timestamp(),
  updated_at TIMESTAMP NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (id),
  KEY idx_device_commands_device_sn (device_sn),
  KEY idx_device_commands_commit_time (commit_time),
  CONSTRAINT fk_device_commands_device
    FOREIGN KEY (device_sn) REFERENCES devices(sn)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =========================
-- ATTENDANCE LOG (RAW ADMS)
-- =========================
CREATE TABLE attendances (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  employee_id BIGINT UNSIGNED NOT NULL,
  device_sn VARCHAR(50) NOT NULL,
  log_time DATETIME NOT NULL,          -- timestamp dari device
  status ENUM('in','out','unknown') NOT NULL DEFAULT 'unknown',
  verify_method VARCHAR(50) NULL,      -- fp / face / pin / card
  raw_payload LONGTEXT NULL,           -- payload mentah ADMS (optional)
  created_at TIMESTAMP NOT NULL DEFAULT current_timestamp(),
  updated_at TIMESTAMP NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (id),
  KEY idx_attendances_employee_time (employee_id, log_time),
  KEY idx_attendances_device_time (device_sn, log_time),
  CONSTRAINT fk_attendances_employee
    FOREIGN KEY (employee_id) REFERENCES employees(id)
    ON DELETE CASCADE,
  CONSTRAINT fk_attendances_device
    FOREIGN KEY (device_sn) REFERENCES devices(sn)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


⸻

🔍 Kenapa schema ini pas untuk ADMS ZKTeco
	•	ADMS kirim log per event → disimpan di attendances.log_time
	•	PIN device = employees.nik → mapping simpel & cepat
	•	raw_payload aman untuk debug (kalau device kirim format aneh)
	•	Clock-in / clock-out harian dihitung di aplikasi (query/grouping)

Contoh:

-- ambil first IN & last OUT per hari
SELECT
  employee_id,
  DATE(log_time) AS work_date,
  MIN(log_time) AS clock_in,
  MAX(log_time) AS clock_out
FROM attendances
WHERE DATE(log_time) = CURDATE()
GROUP BY employee_id, DATE(log_time);
