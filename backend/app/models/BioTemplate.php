<?php
namespace App\Models;

require_once __DIR__ . '/../core/Model.php';
use Model;

class BioTemplate extends Model {
    protected $table = 'bio_templates';
    protected $fillable = [
        'employee_nik',
        'type',
        'no',
        'size',
        'valid',
        'content',
        'version',
        'device_sn'
    ];

    public function employee() {
        return $this->belongsTo(\App\Models\Employee::class, 'employee_nik', 'nik');
    }
}
