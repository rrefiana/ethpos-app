<?php

namespace App\Models;

use App\Models\Concerns\ScopesToUserStore;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockCard extends Model
{
    use HasFactory;
    use ScopesToUserStore;

    protected $fillable = [
        'store_id',
        'product_id',
        'reference_type',
        'reference_code',
        'qty_in',
        'qty_out',
        'balance_pcs',
        'description',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }
}
