<?php
use Phinx\Migration\AbstractMigration;

class SetEmployeesActive extends AbstractMigration
{
    public function up()
    {
        // Update all existing rows to have is_active = 1
        $this->execute("UPDATE employees SET is_active = 1 WHERE is_active IS NULL OR is_active = 0");

        // Ensure default is 1 if not already
        $table = $this->table('employees');
        if ($table->hasColumn('is_active')) {
            $table->changeColumn('is_active', 'integer', ['default' => 1, 'null' => true])
                ->update();
        }
    }
}
