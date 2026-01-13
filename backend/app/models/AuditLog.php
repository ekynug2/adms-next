<?php
namespace App\Models;

require_once __DIR__ . '/../core/Model.php';
use Model;

class AuditLog extends Model {
    protected $table = 'audit_logs';
    protected $fillable = [
        'event_time',
        'event_type',
        'module',
        'description',
        'ip_address',
        'user_agent',
        'is_from_device',
        'device_sn',
        'properties'
    ];
}
