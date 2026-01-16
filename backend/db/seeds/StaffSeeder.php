<?php
declare(strict_types=1);

use Phinx\Seed\AbstractSeed;

class StaffSeeder extends AbstractSeed
{
    public function run(): void
    {

        // Nama untuk generate user tambahan
        $firstNamesMale = ['Budi', 'Andi', 'Rizky', 'Dimas', 'Agus', 'Fajar', 'Hendra', 'Ilham', 'Joko', 'Kevin', 'Lukman', 'Miko'];
        $firstNamesFemale = ['Siti', 'Ayu', 'Nina', 'Putri', 'Rani', 'Dewi', 'Intan', 'Kartika', 'Lia', 'Maya', 'Nabila', 'Olivia'];
        $lastNames = ['Santoso', 'Wijaya', 'Pratama', 'Saputra', 'Kusuma', 'Setiawan', 'Hidayat', 'Permata', 'Siregar', 'Nugroho', 'Wibowo', 'Maulana'];

        // Tambahkan sampai total 50 user => nik 1004 s/d 1050
        for ($i = 4; $i <= 50; $i++) {
            $nik = (string) (1000 + $i);

            $isMale = ($i % 2 === 0);
            $gender = $isMale ? 'Male' : 'Female';

            $first = $isMale
                ? $firstNamesMale[($i - 4) % count($firstNamesMale)]
                : $firstNamesFemale[($i - 4) % count($firstNamesFemale)];

            $last = $lastNames[($i - 4) % count($lastNames)];

            // DOB dibuat bervariasi dan valid (tanggal 01-28)
            $year = 1986 + (($i - 4) % 14);            // 1986..1999
            $month = 1 + (($i - 4) % 12);               // 01..12
            $day = 1 + ((($i - 4) * 2) % 28);         // 01..28
            $dob = sprintf('%04d-%02d-%02d', $year, $month, $day);

            // Hire date bervariasi 2023-01-01 s/d 2023-12-28
            $hMonth = 1 + (($i - 4) % 12);
            $hDay = 1 + ((($i - 4) * 3) % 28);
            $hire = sprintf('2023-%02d-%02d', $hMonth, $hDay);

            // position_id muter 1..3 (Manager/Staff/SPV)
            $positionId = 1 + (($i - 4) % 3);

            // device_privilege: sebagian kecil admin (mis. setiap kelipatan 10)
            $privilege = ($i % 10 === 0) ? 14 : 0;

            $data[] = [
                'nik' => $nik,
                'first_name' => $first,
                'last_name' => $last,
                'date_of_birth' => $dob,
                'gender' => $gender,
                'hire_date' => $hire,
                'position_id' => $positionId,
                'device_privilege' => $privilege,
                'photo_path' => null,
                'is_active' => 1
            ];
        }

        // kalau mau aman biar gak dobel setiap seed run, aktifkan:
        $this->execute('SET FOREIGN_KEY_CHECKS=0');
        $this->table('employees')->truncate();
        $this->execute('SET FOREIGN_KEY_CHECKS=1');

        $this->table('employees')->insert($data)->saveData();
    }
}