<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'illustration',
        'subtitle',
        'description',
        'price',
        'weight_kg',
        'category_id',
        'region_id',
        'cloudinary_id' // public_id de l'image dans Cloudinary
    ];

    protected $attributes = [
        'weight_kg' => 1,
    ];

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function region()
    {
        return $this->belongsTo(Region::class);
    }

    public function orderDetails()
    {
        return $this->hasMany(OrderDetail::class);
    }

    public function favorites()
    {
        return $this->hasMany(Favori::class);
    }

    public function sharedCartItems()
    {
        return $this->hasMany(SharedCartItem::class);
    }

    // === NOUVELLES RELATIONS POUR LES PANIERS ===
    public function basketCompositions()
    {
        return $this->hasMany(BasketComposition::class, 'basket_product_id');
    }

    public function includedInBaskets()
    {
        return $this->hasMany(BasketComposition::class, 'included_product_id');
    }

    public function includedProducts()
    {
        return $this->belongsToMany(Product::class, 'basket_compositions',
            'basket_product_id', 'included_product_id')
            ->withPivot('quantity', 'weight_kg')
            ->withTimestamps();
    }
}
