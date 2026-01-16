<?php

use Phinx\Seed\AbstractSeed;

class TestSeeder extends AbstractSeed
{
    public function run(): void
    {
        // Disable foreign key checks to allow truncation
        $this->execute('SET FOREIGN_KEY_CHECKS=0;');

        $this->table('attendances')->truncate();
        $this->table('employees')->truncate();
        $this->table('positions')->truncate();
        $this->table('departments')->truncate();
        $this->table('devices')->truncate();

        $this->execute('SET FOREIGN_KEY_CHECKS=1;');

        // 1. Departments
        $departments = [
            [
                'id' => 1,
                'name' => 'Technology',
                'description' => 'IT and Engineering'
            ],
            [
                'id' => 2,
                'name' => 'Human Resources',
                'description' => 'HR and Admin'
            ]
        ];
        $this->table('departments')->insert($departments)->saveData();

        // 2. Positions
        $positions = [
            [
                'id' => 1,
                'title' => 'Senior Developer',
                'department_id' => 1
            ],
            [
                'id' => 2,
                'title' => 'HR Manager',
                'department_id' => 2
            ],
            [
                'id' => 3,
                'title' => 'Intern',
                'department_id' => 1
            ]
        ];
        $this->table('positions')->insert($positions)->saveData();

        // 3. Employees
        $employees = [
            [
                'id' => 1,
                'nik' => 'EMP001',
                'first_name' => 'John',
                'last_name' => 'Doe',
                'position_id' => 1,
                'gender' => 'male',
                'hire_date' => '2023-01-01',
                'is_active' => 1 // Active
            ],
            [
                'id' => 2,
                'nik' => 'EMP002',
                'first_name' => 'Jane',
                'last_name' => 'Smith (Deleted)',
                'position_id' => 2,
                'gender' => 'female',
                'hire_date' => '2023-02-01',
                'is_active' => 0 // Soft Deleted
            ],
            [
                'id' => 3,
                'nik' => 'EMP003',
                'first_name' => 'Bob',
                'last_name' => 'Active',
                'position_id' => 3,
                'gender' => 'male',
                'hire_date' => '2024-01-01',
                'is_active' => 1 // Active
            ]
        ];
        $this->table('employees')->insert($employees)->saveData();

        // 4. Devices
        $devices = [
            [
                'id' => 1,
                'sn' => 'TEST-DEVICE-001',
                'alias' => 'Main Entrance',
                'ip_address' => '192.168.1.100',
                'department_id' => 1,
                'trans_interval' => 60,
                'state' => 1
            ]
        ];
        $this->table('devices')->insert($devices)->saveData();

        // 5. Attendance Logs
        // Generate some dates
        $today = date('Y-m-d');
        $yesterday = date('Y-m-d', strtotime('-1 day'));

        $attendances = [];

        // Active Employee (John) - Today (Complete)
        $attendances[] = [
            'employee_id' => 1,
            'device_sn' => 'TEST-DEVICE-001',
            'timestamp' => $today . ' 08:00:00',
            'status' => 'in',
            'verify_method' => 'fp'
        ];
        $attendances[] = [
            'employee_id' => 1,
            'device_sn' => 'TEST-DEVICE-001',
            'timestamp' => $today . ' 17:00:00',
            'status' => 'out',
            'verify_method' => 'fp'
        ];

        // Active Employee (Bob) - Today (Check In Only - In Progress)
        $attendances[] = [
            'employee_id' => 3,
            'device_sn' => 'TEST-DEVICE-001',
            'timestamp' => $today . ' 08:30:00',
            'status' => 'in',
            'verify_method' => 'face'
        ];

        // Soft Deleted Employee (Jane) - Yesterday (Complete)
        // This ensures logs are visible even if employee is deleted
        $attendances[] = [
            'employee_id' => 2,
            'device_sn' => 'TEST-DEVICE-001',
            'timestamp' => $yesterday . ' 09:00:00',
            'status' => 'in',
            'verify_method' => 'card'
        ];
        $attendances[] = [
            'employee_id' => 2,
            'device_sn' => 'TEST-DEVICE-001',
            'timestamp' => $yesterday . ' 18:00:00',
            'status' => 'out',
            'verify_method' => 'card'
        ];

        $this->table('attendances')->insert($attendances)->saveData();
    }
}
