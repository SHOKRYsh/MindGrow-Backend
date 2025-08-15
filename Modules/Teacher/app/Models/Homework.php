<?php

namespace Modules\Teacher\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Modules\Children\Models\Child;

class Homework extends Model
{
    use HasFactory;

    protected $fillable = [
        'child_id',
        'assignment_id',
        'attachments',
        'notes',
        'status',
        'grade',
    ];

    protected $casts = [
        'attachments' => 'array',
    ];

    const ALLOWED_GRADES = [
        'A+', 'A', 'A-', 'B+', 'B', 'B-', 'C+', 'C', 'C-', 'D+', 'D', 'D-', 'F', 
        'Excellent', 'Good', 'Needs Improvement'
    ];

    public function child()
    {
        return $this->belongsTo(Child::class, 'child_id');
    }

    public function assignment()
    {
        return $this->belongsTo(Assignment::class, 'assignment_id');
    }

}
