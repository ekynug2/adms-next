<?php
use Phinx\Seed\AbstractSeed;

class DeviceSeeder extends AbstractSeed
{
    public function run(): void
    {
        $data = [
            [
                'sn' => 'CJAJ233860555',
                'alias' => 'Main Entrance',
                'ip_address' => '192.168.1.201',
                'last_activity' => date('Y-m-d H:i:s'),
                'state' => 1,
                'push_version' => '3.0.1',
                'dev_language' => '83',
                'fw_ver' => 'Ver 1.0.0',
                'department_id' => 1
            ],
            [
                'sn' => 'BADJ233860123',
                'alias' => 'HR Office',
                'ip_address' => '192.168.1.202',
                'last_activity' => date('Y-m-d H:i:s'),
                'state' => 1,
                'push_version' => '3.0.1',
                'dev_language' => '83',
                'fw_ver' => 'Ver 1.0.0',
                'department_id' => 3
            ]
        ];

        $this->table('devices')->insert($data)->saveData();
    }
}
