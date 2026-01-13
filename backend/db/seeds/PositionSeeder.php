<?php
use Phinx\Seed\AbstractSeed;

class PositionSeeder extends AbstractSeed
{
    public function run(): void
    {
        $data = [
            [
                'id' => 1,
                'name' => 'Manager',
                'code' => 'MGR',
                'description' => 'Department Manager'
            ],
            [
                'id' => 2,
                'name' => 'Staff',
                'code' => 'STF',
                'description' => 'Regular Staff'
            ],
            [
                'id' => 3,
                'name' => 'Supervisor',
                'code' => 'SPV',
                'description' => 'Team Supervisor'
            ],
            [
                'id' => 4,
                'name' => 'Intern',
                'code' => 'INT',
                'description' => 'Internship Student'
            ]
        ];

        $this->table('positions')->insert($data)->saveData();
    }
}
