<?php
use Phinx\Migration\AbstractMigration;

class AddForeignKeys extends AbstractMigration
{
    public function change()
    {
        // Departments
        $this->table('departments')
            ->addForeignKey('parent_id', 'departments', 'id', ['delete'=> 'SET_NULL', 'update'=> 'NO_ACTION'])
            ->save();

        // Devices
        $this->table('devices')
             ->addForeignKey('department_id', 'departments', 'id', ['delete'=> 'SET_NULL', 'update'=> 'NO_ACTION'])
             ->save();

        // Employees
        $this->table('employees')
             ->addForeignKey('position_id', 'positions', 'id', ['delete'=> 'SET_NULL', 'update'=> 'NO_ACTION'])
             ->save();

        // Attendances
        $this->table('attendances')
            ->addForeignKey('employee_id', 'employees', 'id', ['delete'=> 'CASCADE', 'update'=> 'NO_ACTION'])
            ->addForeignKey('device_id', 'devices', 'id', ['delete'=> 'SET_NULL', 'update'=> 'NO_ACTION'])
            ->save();
            
        // Bio Templates
        $this->table('bio_templates')
            ->addForeignKey('employee_nik', 'employees', 'nik', ['delete'=> 'CASCADE', 'update'=> 'CASCADE'])
            ->save();
    }
}
