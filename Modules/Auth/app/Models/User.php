<?php

namespace Modules\Auth\Models;

use App\Http\Traits\ArchiveTrait;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;
use Modules\Children\Models\ChildParent;
use Modules\Store\Models\Store;
use Spatie\Permission\Traits\HasPermissions;
use Spatie\Permission\Traits\HasRoles;
use Spatie\Activitylog\Traits\CausesActivity;


class User extends Authenticatable implements \Illuminate\Contracts\Auth\Access\Authorizable
{
    use HasApiTokens, HasRoles, HasPermissions, HasFactory, SoftDeletes, ArchiveTrait, CausesActivity;

    protected $guard_name = 'web';
    protected $fillable = [
        'name',
        'email',
        'country_code',
        'phone',
        'password',
        'gender',
        'profile_image',
        'otp',
        'otp_sent_at',
        'otp_verified_at',
        'otp_expires_at',
        'otp_attempts',
        'wallet'
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    public function children()
    {
        return $this->hasMany(ChildParent::class, 'parent_id');
    }

    public function parents()
    {
        return $this->hasMany(ChildParent::class, 'child_id');
    }

    public function store()
    {
        return $this->hasOne(Store::class, 'user_id');
    }
}
