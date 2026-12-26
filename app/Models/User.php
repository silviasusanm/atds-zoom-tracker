<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    protected $fillable = ['nomor_induk', 'name', 'role', 'password'];
    protected $hidden = ['password', 'remember_token'];

    public function zoomSessions()
    {
        return $this->hasMany(ZoomSession::class, 'dosen_id');
    }

    public function attendances()
    {
        return $this->hasMany(Attendance::class, 'user_id');
    }
}
