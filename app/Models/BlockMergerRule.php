<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BlockMergerRule extends Model
{
    use HasFactory;

    protected $fillable = [
        'block_id',
        'file_type',
        'file_type_label',
        'merging_type',
        'merging_type_label',
        'uses_balance_mode',
        'show_builder_fields',
        'use_plot_title_fields',
        'balance_config',
        'max_files_config',
        'fee_config',
        'size_validation_config',
        'is_active',
    ];

    protected $casts = [
        'uses_balance_mode' => 'boolean',
        'show_builder_fields' => 'boolean',
        'use_plot_title_fields' => 'boolean',
        'balance_config' => 'array',
        'max_files_config' => 'array',
        'fee_config' => 'array',
        'size_validation_config' => 'array',
        'is_active' => 'boolean',
    ];

    public function block()
    {
        return $this->belongsTo(Block::class);
    }
}
