<?php
use Phinx\Migration\AbstractMigration;

class AccessControlSchema extends AbstractMigration
{
    public function change()
    {
        // 1. Create Roles Table
        $this->table('roles')
            ->addColumn('name', 'string', ['limit' => 50])
            ->addColumn('slug', 'string', ['limit' => 50])
            ->addColumn('description', 'text', ['null' => true])
            ->addIndex(['slug'], ['unique' => true])
            ->create();

        // 3. Seed Default Roles (Done directly to ensure ID 1 exists)
        $this->execute("INSERT INTO roles (name, slug, description) VALUES ('Administrator', 'admin', 'Full Access'), ('User', 'user', 'Limited Access')");

        // 2. Add role_id to Users Table
        // Important: signed/unsigned must match. Phinx default PK is signed integer usually.
        $this->table('users')
            ->addColumn('role_id', 'integer', ['null' => true, 'after' => 'password', 'signed' => false]) // Explicitly set signed false if roles.id is unsigned, but Phinx default is signed. Let's try matching standard Phinx behavior.
             // Actually Phinx default 'id' is signed integer.
             // But let's check if we can add it without FK first, then update data, then add FK.
            ->update();
            
        // Update existing users
        $this->execute("UPDATE users SET role_id = 1");

        // Now add FK
        $this->table('users')
            ->addForeignKey('role_id', 'roles', 'id', ['delete'=> 'SET_NULL', 'update'=> 'NO_ACTION'])
            ->save();
    }
}
