<?php
namespace App\Models;

require_once __DIR__ . '/../core/Model.php';
use Model;

class DeviceCommand extends Model {
    protected $table = 'device_commands';
    protected $fillable = [
        'device_sn',
        'content',
        'trans_time',
        'return_value',
        'created_at' // assuming timestamps
    ];

    public function device() {
        return $this->belongsTo(\App\Models\Device::class, 'device_sn', 'sn');
    }
}
