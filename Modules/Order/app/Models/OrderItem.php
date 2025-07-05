<?php

namespace Modules\Order\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Http\Traits\ArchiveTrait;
use Modules\Store\Models\Product;

class OrderItem extends Model
{
    use HasFactory,ArchiveTrait;

    protected $fillable = [
        'order_id',
        'product_id',
        'quantity', 
        'price', 
        'subtotal'
    ];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
    
}
