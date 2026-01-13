<?php
use Phinx\Seed\AbstractSeed;

class UserSeeder extends AbstractSeed
{
    public function run(): void
    {
        // Explicitly get the table object
        $users = $this->table('users');
        
        // Truncate to ensure clean slate and maybe refresh metadata?
        $users->truncate();
        
        $data = [
            [
                'name' => 'Administrator',
                'email' => 'admin@example.com',
                'password' => '$2y$10$4LMnhlqiYsIk8S2balLasutmlTbKmQ0GtqdokHX9QAwcUEtM41M3C', // 'password'
                'role_id' => 1,
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ],
            [
                'name' => 'HR Staff',
                'email' => 'hr@example.com',
                'password' => '$2y$10$4LMnhlqiYsIk8S2balLasutmlTbKmQ0GtqdokHX9QAwcUEtM41M3C', // 'password'
                'role_id' => 2,
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ]
        ];

        $users->insert($data)->saveData();
    }
}
