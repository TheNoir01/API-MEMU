<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ExportProject extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = ['code', 'name', 'destination', 'customs_doc_label', 'status'];

    public function cameras()
    {
        return $this->hasMany(CctvCamera::class, 'project_id');
    }

    public function inventoryTransactions()
    {
        return $this->hasMany(InventoryTransaction::class, 'project_id');
    }
}
