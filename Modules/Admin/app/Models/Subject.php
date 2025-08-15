<?php

namespace Modules\Admin\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Http\Traits\ArchiveTrait;

class Subject extends Model
{
    use HasFactory, SoftDeletes, ArchiveTrait;

    protected $fillable = [
        'name',
        'is_active',
        'grade_ids',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'grade_ids'=> 'array',
    ];

    public function grade()
    {
        return $this->belongsTo(Grade::class);
    }
}
