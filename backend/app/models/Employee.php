<?php
namespace App\Models;

require_once __DIR__ . '/../core/Model.php';
use Model;

class Employee extends Model
{
    protected $table = 'employees';
    protected $fillable = [
        'nik',
        'first_name',
        'last_name',
        'date_of_birth',
        'gender',
        'hire_date',
        'position_id',
        'device_privilege',
        'photo_path',
        'is_active'
    ];

    public function position()
    {
        return $this->belongsTo(\App\Models\Position::class, 'position_id');
    }

    public function attendances()
    {
        return $this->hasMany(\App\Models\Attendance::class, 'employee_id');
    }

    public function bioTemplates()
    {
        return $this->hasMany(\App\Models\BioTemplate::class, 'employee_nik', 'nik');
    }
}
