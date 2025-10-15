<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Attendance extends Model
{
    protected $fillable = [
        'employee_id',
        'uid',
        'state',
        'timestamp',
        'type',
    ];

    protected $casts = [
        'timestamp' => 'datetime',
    ];

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    // Helper methods
    public function isCheckIn()
    {
        return $this->state == 0;
    }

    public function isCheckOut()
    {
        return $this->state == 1;
    }

    public function getStateTextAttribute()
    {
        return match($this->state) {
            0 => 'Check In',
            1 => 'Check Out',
            2 => 'Break Out',
            3 => 'Break In',
            4 => 'Overtime In',
            5 => 'Overtime Out',
            default => 'Unknown',
        };
    }
}
