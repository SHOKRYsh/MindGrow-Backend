<?php

namespace Modules\Store\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Http\Traits\ArchiveTrait;
use Modules\Order\Models\ProductReview;

class Product extends Model
{
    use HasFactory,SoftDeletes, ArchiveTrait;

    protected $fillable = [
        'store_id',
        'name',
        'description',
        'price',
        'stock',
        'image',
        'category_id',
        'is_active'
    ];

    protected $appends = ['average_rating', 'reviews_count'];

    public function getAverageRatingAttribute()
    {
        return $this->reviews()->avg('rating') ?? 0;
    }

    public function getReviewsCountAttribute()
    {
        return $this->reviews()->count();
    }

    public function store()
    {
        return $this->belongsTo(Store::class);
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function reviews()
    {
        return $this->hasMany(ProductReview::class, 'product_id');
    }
}
