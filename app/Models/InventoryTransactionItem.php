<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InventoryTransactionItem extends Model
{
    protected $fillable = ['transaction_id', 'item_id', 'qty', 'notes'];

    protected $casts = ['qty' => 'decimal:2'];

    public function item()
    {
        return $this->belongsTo(Item::class);
    }
}
