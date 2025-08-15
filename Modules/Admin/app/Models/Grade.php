<?php

namespace Modules\Admin\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Http\Traits\ArchiveTrait;
use Modules\Children\Models\Child;

class Grade extends Model
{
    use HasFactory, SoftDeletes, ArchiveTrait;

    protected $fillable = [
        'name',
        'grade_code',
        'is_active',
        'school_id'
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function school()
    {
        return $this->belongsTo(School::class);
    }

    public function getSubjectsAttribute()
    {
        return Subject::whereJsonContains('grade_ids', (string) $this->id)->get();
    }

    public function students()
    {
        return $this->hasMany(Child::class, 'grade_id');
    }

}
