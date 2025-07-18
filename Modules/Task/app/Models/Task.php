<?php

namespace Modules\Task\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Http\Traits\ArchiveTrait;
use Modules\Auth\Models\User;

class Task extends Model
{
    use HasFactory ,SoftDeletes, ArchiveTrait;

    protected $fillable = [
        'parent_id',
        'title',
        'description',
        'reward_amount',
        'reward_type',
        'due_date'
    ];

    public function parent()
    {
        return $this->belongsTo(User::class, 'parent_id');
    }

    public function childTasks()
    {
        return $this->hasMany(ChildTask::class);
    }

}
