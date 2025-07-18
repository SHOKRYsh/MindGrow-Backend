<?php

namespace Modules\Children\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Modules\Task\Models\Task;
use Modules\Auth\Models\User;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;
use Illuminate\Foundation\Auth\User as Authenticatable;

class Child extends Authenticatable implements \Illuminate\Contracts\Auth\Access\Authorizable
{
    use HasFactory, HasApiTokens,HasRoles;

    protected $guard_name = 'web';
    
    protected $fillable = [
        'parent_id',
        'name',
        'gender',
        'date_of_birth',
        'profile_image',
        'login_code',
        'wallet',
        'stars'
    ];

    public function parent()
    {
        return $this->belongsTo(User::class, 'parent_id');
    }

    public function tasks()
    {
        return $this->hasMany(Task::class, 'parent_id');
    }
}
