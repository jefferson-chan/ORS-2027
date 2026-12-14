<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LookupSetting extends Model
{
    protected $fillable = [
        'category',
        'code',
        'label',
        'sub_value',
        'incharge',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }
}
