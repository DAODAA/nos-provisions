<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BasketComposition extends Model
{
    use HasFactory;

    protected $fillable = [
        'basket_product_id',
        'included_product_id',
        'quantity',
        'weight_kg'
    ];

    protected $casts = [
        'quantity' => 'integer',
        'weight_kg' => 'decimal:2',
    ];

    public function basketProduct()
    {
        return $this->belongsTo(Product::class, 'basket_product_id');
    }

    public function includedProduct()
    {
        return $this->belongsTo(Product::class, 'included_product_id');
    }
}