<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'products';

    protected $fillable = [
        'category_id',
        'brand_id',
        'name',
        'slug',
        'price',
        'sale_price',
        'size_up_price',
        'is_customizable',
        'is_best_seller',
        'max_toppings',
        'option_config',
        'is_new',
        'allow_hot',
        'allow_cold',
        'stock',
        'description',
        'image',
        'images',
        'status',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'sale_price' => 'decimal:2',
        'size_up_price' => 'decimal:2',
        'is_customizable' => 'boolean',
        'is_best_seller' => 'boolean',
        'is_new' => 'boolean',
        'allow_hot' => 'boolean',
        'allow_cold' => 'boolean',
        'max_toppings' => 'integer',
        'option_config' => 'array',
        'images' => 'array',
        'stock' => 'integer',
        'status' => 'boolean',
    ];

    protected $appends = [
        'image_url',
    ];

    /**
     * Lấy đường dẫn URL đầy đủ của hình ảnh sản phẩm.
     */
    public function getImageUrlAttribute(): string
    {
        if (!$this->image) {
            return asset('images/no-image.png');
        }

        if (filter_var($this->image, FILTER_VALIDATE_URL)) {
            return $this->image;
        }

        $path = ltrim($this->image, '/');
        if (str_starts_with($path, 'images/')) {
            return asset($path);
        }
        if (str_starts_with($path, 'storage/')) {
            $path = substr($path, 8);
        }

        return asset('storage/' . $path);
    }

    /**
     * Quan hệ: Sản phẩm thuộc về 1 Danh mục.
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    /**
     * Quan hệ: Sản phẩm thuộc về 1 Thương hiệu.
     */
    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class, 'brand_id');
    }

    /**
     * Quan hệ: Sản phẩm có trong nhiều Chi tiết đơn hàng.
     */
    public function orderDetails(): HasMany
    {
        return $this->hasMany(OrderDetail::class, 'product_id');
    }

    /**
     * Quan hệ: Sản phẩm có nhiều Đánh giá.
     */
    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class, 'product_id');
    }

    public function sizes(): HasMany
    {
        return $this->hasMany(ProductSize::class, 'product_id');
    }

    public function allowedToppings()
    {
        return $this->belongsToMany(Topping::class, 'product_toppings', 'product_id', 'topping_id');
    }

    public function branchStocks(): HasMany
    {
        return $this->hasMany(BranchProductStock::class, 'product_id');
    }

    /**
     * Scope: Lọc các sản phẩm đang kinh doanh.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', true);
    }
}
