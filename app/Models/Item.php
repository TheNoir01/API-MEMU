<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Item extends Model
{
    protected $fillable = ['company_id', 'item_code', 'name', 'specification', 'unit', 'hs_code'];

    public function company()
    {
        return $this->belongsTo(Company::class);
    }
}
