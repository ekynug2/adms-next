<?php
use Phinx\Migration\AbstractMigration;

class AddAdmsFieldsToDevices extends AbstractMigration
{
    public function change()
    {
        $table = $this->table('devices');
        $table->addColumn('trans_times', 'string', ['limit' => 100, 'null' => true, 'default' => '00:00;14:00'])
            ->addColumn('trans_interval', 'integer', ['null' => true, 'default' => 1])
            ->addColumn('log_stamp', 'integer', ['null' => true, 'default' => 0])
            ->addColumn('op_stamp', 'integer', ['null' => true, 'default' => 0])
            ->addColumn('photo_stamp', 'integer', ['null' => true, 'default' => 0])
            ->addColumn('timezone', 'string', ['limit' => 20, 'null' => true])
            ->addColumn('realtime', 'integer', ['null' => true, 'default' => 1])
            ->addColumn('delay', 'integer', ['null' => true, 'default' => 10])
            ->update();
    }
}
