<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class InventoryTransaction extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'project_id', 'type', 'doc_number', 'surat_jalan_number', 'customs_doc_type',
        'customs_doc_number', 'transaction_date', 'notes', 'created_by',
    ];

    protected $casts = ['transaction_date' => 'date'];

    public function items()
    {
        return $this->hasMany(InventoryTransactionItem::class, 'transaction_id');
    }
}
