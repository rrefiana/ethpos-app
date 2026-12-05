<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockTransfer extends Model
{
    use HasFactory;

    protected $fillable = [
        'transfer_code',
        'from_store_id',
        'to_store_id',
        'product_id',
        'product_unit_id',
        'user_id',
        'approved_by',
        'approved_at',
        'approval_notes',
        'request_notes',
        'qty',
        'total_pcs',
        'transfer_date',
        'status',
        'received_pcs',
        'received_by',
        'received_at',
        'receiving_notes',
    ];

    protected $casts = [
        'transfer_date' => 'date',
        'received_at' => 'datetime',
        'received_pcs' => 'integer',
        'approved_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::addGlobalScope('user_store', function (Builder $builder): void {
            $user = auth()->user();

            // Transfer terlihat oleh pengguna cabang asal maupun cabang tujuan saja.
            if (! $user || $user->isAdmin() || ($user->isManager() && $user->store_id === null)) {
                return;
            }

            if ($user->store_id === null) {
                $builder->whereRaw('1 = 0');

                return;
            }

            $builder->where(function (Builder $query) use ($user): void {
                $query->where('from_store_id', $user->store_id)
                    ->orWhere('to_store_id', $user->store_id);
            });
        });
    }

    public function fromStore(): BelongsTo
    {
        return $this->belongsTo(Store::class, 'from_store_id');
    }

    public function toStore(): BelongsTo
    {
        return $this->belongsTo(Store::class, 'to_store_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function productUnit(): BelongsTo
    {
        return $this->belongsTo(ProductUnit::class);
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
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
