<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class SharedCart extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'is_paid'
    ];

    protected $casts = [
        'is_paid' => 'boolean'
    ];

    protected static function boot()
    {
        parent::boot();
        
        static::creating(function ($model) {
            $model->token = Str::random(32);
        });
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function items()
    {
        return $this->hasMany(SharedCartItem::class);
    }

    public function payments()
    {
        return $this->hasManyThrough(SharedCartPayment::class, SharedCartItem::class, 'shared_cart_id', 'cart_item_id');
    }

    // Calculer le total
    public function calculateTotal()
    {
        return $this->items->sum(function($item) {
            return $item->price * $item->quantity;
        });
    }

    // Calculer le total payé
    public function calculatePaidTotal()
    {
        $total = 0;
        foreach ($this->items as $item) {
            $paidQty = $item->quantity - $item->remaining_quantity;
            $total += $item->price * $paidQty;
        }
        return $total;
    }

    // Calculer le total restant
    public function calculateRemainingTotal()
    {
        $total = 0;
        foreach ($this->items as $item) {
            $total += $item->price * $item->remaining_quantity;
        }
        return $total;
    }

    // Vérifier si tout est payé
    public function isFullyPaid()
    {
        return $this->items->every(function($item) {
            return $item->remaining_quantity <= 0;
        });
    }
}