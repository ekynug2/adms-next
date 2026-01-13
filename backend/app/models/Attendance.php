<?php
namespace App\Models;

require_once __DIR__ . '/../core/Model.php';
use Model;

class Attendance extends Model {
    protected $table = 'attendances';
    protected $fillable = [
        'employee_id',
        'timestamp', // or check_time
        'status', // check_in, check_out, etc.
        'verification_mode',
        'device_sn',
        'photo_path',
        'created_at'
    ];

    public function employee() {
        return $this->belongsTo(\App\Models\Employee::class, 'employee_id');
    }

    public function device() {
        return $this->belongsTo(\App\Models\Device::class, 'device_sn', 'sn');
    }
}
