<?php

namespace Modules\Teacher\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Modules\Admin\Models\Grade;
use Modules\Admin\Models\Subject;
use Modules\Auth\Models\User;
use Modules\Children\Models\Child;

class Assignment extends Model
{
    use HasFactory;

    protected $fillable = [
        'teacher_id',
        'title',
        'description',
        'attachments',
        'due_date',
        'parent_message',
        'subject_id',
        'assigned_student_id',
        'assigned_grade_id',
    ];

    protected $casts = [
        'attachments' => 'array',
        'due_date' => 'datetime',
    ];

    public function teacher()
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function subject()
    {
        return $this->belongsTo(Subject::class, 'subject_id');
    }

    public function grade()
    {
        return $this->belongsTo(Grade::class, 'assigned_grade_id');
    }

    public function student()
    {
        return $this->belongsTo(Child::class, 'assigned_student_id');
    }

    public function homeworks()
    {
        return $this->hasMany(Homework::class, 'assignment_id');
    }

}
