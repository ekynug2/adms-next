<?php
namespace App\Models;

require_once __DIR__ . '/../core/Model.php';
use Model;

class Position extends Model {
    protected $table = 'positions';
    protected $fillable = [
        'name',
        'code',
        'description'
    ];

    public function employees() {
        return $this->hasMany(\App\Models\Employee::class, 'position_id');
    }
}
