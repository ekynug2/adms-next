<?php
use Phinx\Migration\AbstractMigration;

class AddClockInOutToAttendances extends AbstractMigration
{
    public function change()
    {
        $table = $this->table('attendances');

        // Add clock_in and clock_out columns
        $table
            ->addColumn('clock_in', 'time', ['null' => true, 'after' => 'status'])
            ->addColumn('clock_out', 'time', ['null' => true, 'after' => 'clock_in'])
            ->addColumn('date', 'date', ['null' => true, 'after' => 'timestamp'])
            ->update();

        // Add index for better query performance on date and employee_id
        $table
            ->addIndex(['employee_id', 'date'], ['unique' => true, 'name' => 'idx_attendance_employee_date'])
            ->update();
    }
}
