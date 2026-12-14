<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Company extends Model
{
    protected $fillable = ['code', 'name', 'logo_path'];

    public function items()
    {
        return $this->hasMany(Item::class);
    }
}
