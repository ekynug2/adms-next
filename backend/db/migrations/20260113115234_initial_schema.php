<?php
use Phinx\Migration\AbstractMigration;

class InitialSchema extends AbstractMigration
{
    public function change()
    {
        // 1. Create Tables (without Foreign Keys first)

        // Users
        $this->table('users')
            ->addColumn('name', 'string', ['limit' => 100])
            ->addColumn('email', 'string', ['limit' => 100])
            ->addColumn('password', 'string', ['limit' => 255])
            ->addColumn('created_at', 'datetime', ['default' => 'CURRENT_TIMESTAMP'])
            ->addColumn('updated_at', 'datetime', ['null' => true])
            ->addIndex(['email'], ['unique' => true])
            ->create();

        // Departments
        $this->table('departments')
            ->addColumn('name', 'string', ['limit' => 100])
            ->addColumn('code', 'string', ['limit' => 50, 'null' => true])
            ->addColumn('parent_id', 'integer', ['null' => true, 'signed' => false])
            ->create();

        // Positions
        $this->table('positions')
            ->addColumn('name', 'string', ['limit' => 100])
            ->addColumn('code', 'string', ['limit' => 50, 'null' => true])
            ->addColumn('description', 'text', ['null' => true])
            ->create();

        // Devices
        $this->table('devices')
            ->addColumn('sn', 'string', ['limit' => 50])
            ->addColumn('alias', 'string', ['limit' => 100, 'null' => true])
            ->addColumn('ip_address', 'string', ['limit' => 50, 'null' => true])
            ->addColumn('last_activity', 'datetime', ['null' => true])
            ->addColumn('state', 'integer', ['default' => 1])
            ->addColumn('push_version', 'string', ['limit' => 20, 'null' => true])
            ->addColumn('dev_language', 'string', ['limit' => 20, 'null' => true])
            ->addColumn('fw_ver', 'string', ['limit' => 50, 'null' => true])
            ->addColumn('user_count', 'integer', ['default' => 0])
            ->addColumn('fp_count', 'integer', ['default' => 0])
            ->addColumn('face_count', 'integer', ['default' => 0])
            ->addColumn('transaction_count', 'integer', ['default' => 0])
            ->addColumn('department_id', 'integer', ['null' => true, 'signed' => false])
            ->addIndex(['sn'], ['unique' => true])
            ->create();

        // Employees
        $this->table('employees')
            ->addColumn('nik', 'string', ['limit' => 50])
            ->addColumn('first_name', 'string', ['limit' => 100])
            ->addColumn('last_name', 'string', ['limit' => 100, 'null' => true])
            ->addColumn('date_of_birth', 'date', ['null' => true])
            ->addColumn('gender', 'string', ['limit' => 10, 'null' => true])
            ->addColumn('hire_date', 'date', ['null' => true])
            ->addColumn('position_id', 'integer', ['null' => true, 'signed' => false])
            ->addColumn('device_privilege', 'integer', ['default' => 0])
            ->addColumn('photo_path', 'string', ['limit' => 255, 'null' => true])
            ->addIndex(['nik'], ['unique' => true])
            ->create();

        // Attendances
        $this->table('attendances')
            ->addColumn('employee_id', 'integer', ['signed' => false])
            ->addColumn('device_id', 'integer', ['null' => true, 'signed' => false])
            ->addColumn('timestamp', 'datetime')
            ->addColumn('status', 'string', ['limit' => 50]) // check_in, check_out, etc.
            ->addColumn('verification_mode', 'integer', ['default' => 1])
            ->create();

        // Device Commands
        $this->table('device_commands')
            ->addColumn('device_sn', 'string', ['limit' => 50])
            ->addColumn('content', 'text')
            ->addColumn('trans_time', 'datetime', ['null' => true])
            ->addColumn('return_value', 'string', ['limit' => 255, 'null' => true])
            ->addColumn('created_at', 'datetime', ['default' => 'CURRENT_TIMESTAMP'])
            ->create();

        // Audit Logs
        $this->table('audit_logs')
            ->addColumn('user_id', 'integer', ['null' => true, 'signed' => false])
            ->addColumn('module', 'string', ['limit' => 50])
            ->addColumn('action', 'string', ['limit' => 50])
            ->addColumn('details', 'text', ['null' => true])
            ->addColumn('event_time', 'datetime', ['default' => 'CURRENT_TIMESTAMP'])
            ->addColumn('ip_address', 'string', ['limit' => 50, 'null' => true])
            ->create();
            
        // Bio Templates (Fingerprint/Face)
         $this->table('bio_templates')
            ->addColumn('employee_nik', 'string', ['limit' => 50])
            ->addColumn('type', 'integer') // 0=FP, 1=Face
            ->addColumn('no', 'integer') // Index
            ->addColumn('index', 'integer')
            ->addColumn('alg_ver', 'string', ['limit' => 10])
            ->addColumn('template', 'text')
            ->create();


        // 2. Add Foreign Keys - MOVED TO SEPARATE MIGRATION TO PREVENT ERRORS
    }
}
