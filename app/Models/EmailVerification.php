<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmailVerification extends Model
{
    protected $fillable = [
        'email',
        'code',
        'is_verified',
    ];

    protected $casts = [
        'is_verified' => 'boolean',
    ];
}
