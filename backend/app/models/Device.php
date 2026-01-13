<?php
namespace App\Models;

require_once __DIR__ . '/../core/Model.php';
use Model;

class Device extends Model {
    protected $table = 'devices';
    protected $fillable = [
        'sn',
        'alias',
        'ip_address',
        'last_activity',
        'state',
        'push_version',
        'dev_language',
        'fw_ver',
        'user_count',
        'fp_count',
        'face_count',
        'transaction_count',
        'department_id'
    ];

    public function department() {
        return $this->belongsTo(\App\Models\Department::class, 'department_id');
    }
}
