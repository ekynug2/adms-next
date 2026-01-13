<?php
use Phinx\Seed\AbstractSeed;

class DepartmentSeeder extends AbstractSeed
{
    public function run(): void
    {
        $data = [
            [
                'id' => 1,
                'name' => 'Head Office',
                'code' => 'HO',
                'parent_id' => null
            ],
            [
                'id' => 2,
                'name' => 'IT Department',
                'code' => 'IT',
                'parent_id' => 1
            ],
            [
                'id' => 3,
                'name' => 'HR Department',
                'code' => 'HR',
                'parent_id' => 1
            ],
            [
                'id' => 4,
                'name' => 'Finance',
                'code' => 'FIN',
                'parent_id' => 1
            ]
        ];

        $this->table('departments')->insert($data)->saveData();
    }
}
