<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrsRecord extends Model
{
    protected $fillable = [
        'id_no',
        'payee',
        'office',
        'rc_code',
        'particulars',
        'pap',
        'object_code',
        'amount',
        'activity_code',
        'head_incharge',
        'date_created',
        'head_position',
        'budget_chief',
        'designation',
        'serial_no',
        'fund_cluster',
        'transaction_type',
        'allotment_class',
        'expense_class',
        'email',
        'submission_id',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'date_created' => 'datetime',
        ];
    }
}
