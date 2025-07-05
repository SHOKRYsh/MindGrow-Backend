<?php

namespace Modules\Order\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Http\Traits\ArchiveTrait;
use Modules\Auth\Models\User;
use Modules\Store\Models\Store;

class Order extends Model
{
    use HasFactory,SoftDeletes, ArchiveTrait;

    protected $fillable = [
        'user_id', 
        'store_id', 
        'total_amount', 
        'status' // Pending | Accepted | Delivered | Canceled |
    ];


    public function customer()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function store()
    {
        return $this->belongsTo(Store::class);
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

     public const STATUSES = [
        'Pending'    => 'Pending',
        'Approved'   => 'Approved',
        'Cancelled'   => 'Cancelled',
        'Prepared'   => 'Prepared', // تم التجهيز
        'Shipped'    => 'Shipped', //تم الشحن 
        'Delivered'  => 'Delivered',
    ];
}
