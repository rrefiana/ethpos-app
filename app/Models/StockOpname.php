<?php

namespace App\Models;

use App\Models\Concerns\ScopesToUserStore;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StockOpname extends Model
{
    use HasFactory;
    use ScopesToUserStore;

    protected $fillable = [
        'store_id',
        'product_id',
        'user_id',
        'system_qty_pcs',
        'physical_qty_pcs',
        'difference_pcs',
        'status',
        'approved_by',
        'reviewed_by',
        'reviewed_at',
        'review_notes',
        'notes',
    ];

    public function product(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function store(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function requester(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
