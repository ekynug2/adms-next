<?php
namespace App\Models;

require_once __DIR__ . '/../core/Model.php';
use Model;

class Department extends Model {
    protected $table = 'departments';
    protected $fillable = [
        'name',
        'code',
        'parent_id'
    ];

    public function devices() {
        return $this->hasMany(\App\Models\Device::class, 'department_id');
    }

    public function parent() {
        return $this->belongsTo(\App\Models\Department::class, 'parent_id');
    }

    public function children() {
        return $this->hasMany(\App\Models\Department::class, 'parent_id');
    }
}
