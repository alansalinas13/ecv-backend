<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class Appointment extends Model {
    protected $fillable = [
        'user_id',
        'doctor_id',
        'appointment_date',
        'status'
    ];

    public function startsAt(): Carbon {
        return Carbon::parse($this->appointment_date, config('app.timezone'));
    }

    public function getStatusChangeDeadlineAttribute(): string {
        return $this->startsAt()->toIso8601String();
    }

    public function user() {
        return $this->belongsTo(User::class);
    }

    public function doctor() {
        return $this->belongsTo(Doctor::class);
    }
}
