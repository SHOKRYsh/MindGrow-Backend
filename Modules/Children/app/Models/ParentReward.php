<?php

namespace Modules\Children\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Modules\Auth\Models\User;

class ParentReward extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'title',
        'image',
        'reward_message',
        'reusable_count',
        'is_active',
        'description',
        'price',
        'children_ids'
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'children_ids' => 'array'
    ];

    public function parent()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function orders()
    {
        return $this->hasMany(RewardOrder::class);
    }

    public function assignedChildren()
    {
        return $this->parent->children()->whereIn('id', $this->children_ids ?? []);
    }
}
