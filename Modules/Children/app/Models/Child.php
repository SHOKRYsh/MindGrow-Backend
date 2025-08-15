<?php

namespace Modules\Children\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Modules\Task\Models\Task;
use Modules\Auth\Models\User;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Modules\Admin\Models\Grade;
use Modules\Teacher\Models\Assignment;
use Modules\Teacher\Models\Homework;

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
        'grade_id',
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
    public function grade()
    {
        return $this->belongsTo(Grade::class, 'grade_id');
    }

    public function assignments()
    {
        return $this->hasMany(Assignment::class, 'assigned_student_id');
    }

    public function gradeAssignments()
    {
        return $this->hasMany(Assignment::class, 'assigned_grade_id', 'grade_id');
    }

    public function homework()
    {
        return $this->hasMany(Homework::class, 'child_id');
    }
}
