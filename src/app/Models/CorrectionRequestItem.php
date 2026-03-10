<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CorrectionRequestItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'request_id',
        'change_type',
        'before_value',
        'after_value',
    ];

    public function request()
    {
        return $this->belongsTo(CorrectionRequest::class, 'request_id');
    }
}

