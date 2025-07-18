<?php

namespace Modules\Task\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Http\Traits\ArchiveTrait;
use Modules\Auth\Models\User;
use Modules\Children\Models\Child;

class ChildTask extends Model
{
    use HasFactory,SoftDeletes, ArchiveTrait;

    protected $fillable = [
        'child_id',
        'task_id',
        'status',
        'completion_note',
        'completed_at', 
        'approved_at'
    ];

    protected $casts=[
        'completion_note' => 'array'
    ];

    public function child()
    {
        return $this->belongsTo(Child::class, 'child_id');
    }

    public function task()
    {
        return $this->belongsTo(Task::class);
    }
}
