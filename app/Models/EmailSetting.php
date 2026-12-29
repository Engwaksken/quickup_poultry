<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmailSetting extends Model
{
    protected $fillable = [
        'smtp_host', 'smtp_port', 'smtp_user', 'smtp_password', 'smtp_secure',
        'from_email', 'from_name', 'is_active',
    ];
}
