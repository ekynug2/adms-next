<?php
use Phinx\Migration\AbstractMigration;

class RefactorAttendancesToRawEvents extends AbstractMigration
{
    public function up()
    {
        // Drop the old attendances table and recreate with new schema
        $this->table('attendances')->drop()->save();

        // Create new attendances table with raw events schema
        $this->table('attendances')
            ->addColumn('employee_id', 'biginteger', ['signed' => false])
            ->addColumn('device_sn', 'string', ['limit' => 50])
            ->addColumn('log_time', 'datetime')
            ->addColumn('status', 'enum', [
                'values' => ['in', 'out', 'unknown'],
                'default' => 'unknown'
            ])
            ->addColumn('verify_method', 'string', ['limit' => 50, 'null' => true])
            ->addColumn('raw_payload', 'text', ['null' => true, 'limit' => \Phinx\Db\Adapter\MysqlAdapter::TEXT_LONG])
            ->addColumn('created_at', 'timestamp', ['default' => 'CURRENT_TIMESTAMP'])
            ->addColumn('updated_at', 'timestamp', [
                'default' => 'CURRENT_TIMESTAMP',
                'update' => 'CURRENT_TIMESTAMP'
            ])
            ->addIndex(['employee_id', 'log_time'], ['name' => 'idx_attendances_employee_time'])
            ->addIndex(['device_sn', 'log_time'], ['name' => 'idx_attendances_device_time'])
            ->create();

        // Update device_commands to add commit_time if not exists
        $deviceCommands = $this->table('device_commands');
        if (!$deviceCommands->hasColumn('commit_time')) {
            $deviceCommands
                ->addColumn('commit_time', 'datetime', [
                    'null' => true,
                    'after' => 'content'
                ])
                ->update();
        }

        // Update devices table: change trans_times from string to int if needed
        $devices = $this->table('devices');

        // Add delay column if not exists
        if (!$devices->hasColumn('delay')) {
            $devices
                ->addColumn('delay', 'integer', ['default' => 0, 'after' => 'realtime'])
                ->update();
        }
    }

    public function down()
    {
        // Recreate original attendances schema
        $this->table('attendances')->drop()->save();

        $this->table('attendances')
            ->addColumn('employee_id', 'integer', ['signed' => false])
            ->addColumn('device_id', 'integer', ['null' => true, 'signed' => false])
            ->addColumn('timestamp', 'datetime')
            ->addColumn('date', 'date', ['null' => true])
            ->addColumn('status', 'string', ['limit' => 50])
            ->addColumn('clock_in', 'time', ['null' => true])
            ->addColumn('clock_out', 'time', ['null' => true])
            ->addColumn('verification_mode', 'integer', ['default' => 1])
            ->create();
    }
}
