<?php

namespace Modules\Store\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Http\Traits\ArchiveTrait;
use Modules\Auth\Models\User;

class Store extends Model
{
    use HasFactory,SoftDeletes, ArchiveTrait;

    protected $fillable = [
        'user_id',
        'store_name',
        'store_description',
        'logo',
        'address',
        'commercial_registry',
        'national_id',
        'is_active',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // public function products()
    // {
    //     return $this->hasMany(Product::class);
    // }
   
}
