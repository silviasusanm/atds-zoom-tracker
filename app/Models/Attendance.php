<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Attendance extends Model
{
    protected $fillable = [
        'user_id', 'zoom_session_id', 'join_time', 'leave_time', 'duration_minutes', 'status'
    ];

    protected $casts = [
        'join_time'  => 'datetime',
        'leave_time' => 'datetime',
    ];

    public function mahasiswa()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function zoomSession()
    {
        return $this->belongsTo(ZoomSession::class, 'zoom_session_id');
    }
}
