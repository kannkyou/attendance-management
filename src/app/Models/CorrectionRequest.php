<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CorrectionRequest extends Model
{
    use HasFactory;

    protected $fillable = [
        'attendance_id',
        'request_user',
        'status',
        'reason',
        'approved_by',
        'approved_at',
    ];

    protected $casts = [
        'approved_at' => 'datetime',
    ];

    public function attendance()
    {
        return $this->belongsTo(Attendance::class, 'attendance_id');
    }

    public function items()
    {
        return $this->hasMany(CorrectionRequestItem::class, 'request_id');
    }

    public function requestUser()
    {
        return $this->belongsTo(User::class, 'request_user');
    }

    public function approvedUser()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}