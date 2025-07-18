<?php

namespace Modules\Children\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class RewardOrder extends Model
{
    use HasFactory;

    protected $fillable = [
        'child_id',
        'parent_reward_id',
        'status', //  Pending, Delivered
    ];

    public function child()
    {
        return $this->belongsTo(Child::class, 'child_id');
    }

    public function reward()
    {
        return $this->belongsTo(ParentReward::class, 'parent_reward_id');
    }
} 