<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Brand extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'brands';

    protected $fillable = [
        'name',
        'slug',
        'image',
        'status',
    ];

    protected $casts = [
        'status' => 'boolean',
    ];

    protected $appends = [
        'image_url',
    ];

    /**
     * Lấy đường dẫn URL đầy đủ của hình ảnh thương hiệu.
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
        if (str_starts_with($path, 'storage/')) {
            $path = substr($path, 8);
        }

        return asset('storage/' . $path);
    }

    /**
     * Quan hệ: 1 Thương hiệu có nhiều Sản phẩm.
     */
    public function products(): HasMany
    {
        return $this->hasMany(Product::class, 'brand_id');
    }

    /**
     * Scope: Lọc các thương hiệu đang hoạt động.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', true);
    }
}
