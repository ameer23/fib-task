<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payout extends Model
{
    protected $fillable = [
        'reference',
        'fib_payout_id',
        'target_iban',
        'amount',
        'currency',
        'description',
        'status',
        'authorized_at',
        'failed_at',
    ];

    protected function casts(): array
    {
        return [
            'authorized_at' => 'datetime',
            'failed_at' => 'datetime',
        ];
    }
}
