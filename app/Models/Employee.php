<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Employee extends Model
{
    protected $fillable = [
        'uid',
        'employee_id',
        'name',
        'email',
        'department',
        'position',
    ];

    public function attendances()
    {
        return $this->hasMany(Attendance::class);
    }

    public function todayAttendance()
    {
        return $this->hasMany(Attendance::class)
            ->whereDate('timestamp', today());
    }
}
