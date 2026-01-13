<?php
namespace App\Models;

require_once __DIR__ . '/../core/Model.php';
use Model;

class User extends Model {
    protected $table = 'users';
    protected $fillable = [
        'name',
        'email',
        'password',
        'created_at',
        'updated_at',
        'role_id'
    ];

    public function role() {
        return $this->belongsTo(\App\Models\Role::class, 'role_id');
    }
}
