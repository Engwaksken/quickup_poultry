<?php

namespace App\Models;

use Illuminate\Auth\Authenticatable;
use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;
use Illuminate\Database\Eloquent\Model;

class User extends Model implements AuthenticatableContract
{
    use Authenticatable;

    const UPDATED_AT = null;

    protected $fillable = [
        'name', 'email', 'password', 'role', 'branch_id', 'status', 'last_login',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected $casts = [
        'last_login' => 'datetime',
    ];

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function member()
    {
        return $this->hasOne(Member::class);
    }

    public function isAdmin(): bool
    {
        return in_array($this->role, ['admin', 'administrator']);
    }

    public function isMember(): bool
    {
        return $this->role === 'member';
    }

    public function isAccountant(): bool
    {
        return in_array($this->role, ['admin', 'administrator', 'accountant', 'finance']);
    }

    public function isBranchManager(): bool
    {
        return in_array($this->role, ['admin', 'administrator', 'branch_manager', 'manager']);
    }

    public function canEdit(): bool
    {
        return in_array($this->role, ['admin', 'administrator', 'branch_manager', 'manager', 'accountant', 'finance']);
    }

    public static function menuMap(): array
    {
        return [
            'dashboard'    => ['admin', 'administrator', 'accountant', 'finance', 'branch_manager', 'manager', 'staff', 'member'],
            'branches'     => ['admin', 'administrator', 'manager'],
            'members'      => ['admin', 'administrator', 'manager', 'branch_manager', 'staff'],
            'birds'        => ['admin', 'administrator', 'manager', 'branch_manager', 'staff', 'member'],
            'sales'        => ['admin', 'administrator', 'accountant', 'finance', 'manager', 'branch_manager'],
            'expenses'     => ['admin', 'administrator', 'accountant', 'finance', 'manager'],
            'donations'    => ['admin', 'administrator', 'accountant', 'finance', 'manager'],
            'investments'  => ['admin', 'administrator', 'accountant', 'finance', 'manager'],
            'fees'         => ['admin', 'administrator', 'accountant', 'finance', 'manager', 'branch_manager'],
            'products'     => ['admin', 'administrator', 'accountant', 'finance', 'manager', 'branch_manager', 'staff', 'field_officer'],
            'crops'        => ['admin', 'administrator', 'accountant', 'finance', 'manager', 'branch_manager', 'staff', 'field_officer'],
            'assets'       => ['admin', 'administrator', 'accountant', 'finance', 'manager', 'branch_manager'],
            'funding'      => ['admin', 'administrator', 'accountant', 'finance', 'manager'],
            'reports'      => ['admin', 'administrator', 'accountant', 'finance', 'manager'],
            'users'        => ['admin', 'administrator'],
            'member_dashboard' => ['member'],
        ];
    }

    /** Route middleware that lets in exactly the roles that can see a menu item. */
    public static function menuMiddleware(string $key): string
    {
        return 'role:'.implode(',', self::menuMap()[$key]);
    }

    public function canAccessMenu(string $key): bool
    {
        $map = self::menuMap();

        return in_array($this->role, $map[$key] ?? [], true);
    }
}
