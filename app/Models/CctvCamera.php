<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CctvCamera extends Model
{
    use HasFactory;

    protected $fillable = ['project_id', 'name', 'zone', 'rtsp_url', 'stream_path', 'is_active', 'status'];
}
