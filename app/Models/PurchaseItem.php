<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PurchaseItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'purchase_id',
        'product_id',
        'product_unit_id',
        'qty',
        'multiplier',
        'total_pcs',
        'price',
        'subtotal',
    ];

    protected static function booted(): void
    {
        static::addGlobalScope('user_store', function (Builder $builder): void {
            $user = auth()->user();

            if (! $user || $user->isAdmin() || ($user->isManager() && $user->store_id === null)) {
                return;
            }

            if ($user->store_id === null) {
                $builder->whereRaw('1 = 0');

                return;
            }

            // Baris item tidak menyimpan store_id, jadi cakupannya mengikuti transaksi pembelian.
            $builder->whereIn('purchase_id', Purchase::query()
                ->select('id')
                ->where('store_id', $user->store_id));
        });
    }

    public function purchase(): BelongsTo
    {
        return $this->belongsTo(Purchase::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function productUnit(): BelongsTo
    {
        return $this->belongsTo(ProductUnit::class);
    }

    public function returns(): HasMany
    {
        return $this->hasMany(PurchaseReturn::class);
    }
}
