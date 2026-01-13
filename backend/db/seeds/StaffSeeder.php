<?php
use Phinx\Seed\AbstractSeed;

class StaffSeeder extends AbstractSeed
{
    public function run(): void
    {
        $data = [
            [
                'nik' => '1001',
                'first_name' => 'John',
                'last_name' => 'Doe',
                'date_of_birth' => '1990-01-01',
                'gender' => 'Male',
                'hire_date' => '2023-01-01',
                'position_id' => 1, // Manager
                'device_privilege' => 14, // Admin in device usually
                'photo_path' => null
            ],
            [
                'nik' => '1002',
                'first_name' => 'Jane',
                'last_name' => 'Smith',
                'date_of_birth' => '1992-05-15',
                'gender' => 'Female',
                'hire_date' => '2023-02-01',
                'position_id' => 2, // Staff
                'device_privilege' => 0, // User
                'photo_path' => null
            ],
            [
                'nik' => '1003',
                'first_name' => 'Alice',
                'last_name' => 'Johnson',
                'date_of_birth' => '1995-10-20',
                'gender' => 'Female',
                'hire_date' => '2023-03-01',
                'position_id' => 3, // SPV
                'device_privilege' => 0,
                'photo_path' => null
            ]
        ];

        $this->table('employees')->insert($data)->saveData();
    }
}
