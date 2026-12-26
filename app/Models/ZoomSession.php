<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ZoomSession extends Model
{
    protected $fillable = ['title', 'meeting_id', 'dosen_id', 'start_time', 'end_time'];

    protected $casts = [
        'start_time' => 'datetime',
        'end_time'   => 'datetime',
    ];

    public function dosen()
    {
        return $this->belongsTo(User::class, 'dosen_id');
    }

    public function attendances()
    {
        return $this->hasMany(Attendance::class, 'zoom_session_id');
    }
}
