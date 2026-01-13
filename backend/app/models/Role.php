<?php
namespace App\Models;

require_once __DIR__ . '/../core/Model.php';
use Model;

class Role extends Model {
    protected $table = 'roles';
    protected $fillable = [
        'name',
        'slug',
        'description'
    ];

    public function users() {
        return $this->hasMany(\App\Models\User::class, 'role_id');
    }
}
