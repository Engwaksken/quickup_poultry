<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Branch extends Model
{
    const UPDATED_AT = null;

    protected $fillable = ['name', 'location', 'manager_name', 'phone', 'status'];

    public function members()
    {
        return $this->hasMany(Member::class);
    }

    public function birds()
    {
        return $this->hasMany(Bird::class);
    }

    public function users()
    {
        return $this->hasMany(User::class);
    }
}
