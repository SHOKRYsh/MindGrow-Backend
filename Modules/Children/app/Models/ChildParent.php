<?php

namespace Modules\Children\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Http\Traits\ArchiveTrait;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Auth\Models\User;

class ChildParent extends Model
{
    use HasFactory, SoftDeletes, ArchiveTrait;

    protected $fillable = [
        'child_id',
        'parent_id',
    ];

    public function child()
    {
        return $this->belongsTo(User::class, 'child_id');
    }

    public function parent()
    {
        return $this->belongsTo(User::class, 'parent_id');
    }

}
