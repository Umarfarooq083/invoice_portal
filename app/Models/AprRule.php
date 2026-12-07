<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class AprRule extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'block_id',
        'percentage',
    ];

    protected $casts = [
        'percentage' => 'float',
    ];

    public function block()
    {
        return $this->belongsTo(Block::class);
    }
}
