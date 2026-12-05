<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PurchaseReturn extends Model
{
    use HasFactory;

    protected $fillable = [
        'purchase_id',
        'store_id',
        'purchase_item_id',
        'product_id',
        'product_unit_id',
        'user_id',
        'approved_by',
        'qty_returned',
        'total_pcs_returned',
        'reason',
        'status',
        'reviewed_at',
        'review_notes',
    ];

    protected $casts = [
        'qty_returned' => 'integer',
        'total_pcs_returned' => 'integer',
        'reviewed_at' => 'datetime',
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

            $builder->where('store_id', $user->store_id);
        });
    }

    public function purchase(): BelongsTo
    {
        return $this->belongsTo(Purchase::class)->withoutGlobalScopes();
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function purchaseItem(): BelongsTo
    {
        return $this->belongsTo(PurchaseItem::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function productUnit(): BelongsTo
    {
        return $this->belongsTo(ProductUnit::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
