<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Loan extends Model
{
    protected $fillable = [
        'asset_id',
        'quantity',
        'returned_quantity',
        'user_id',
        'borrower_name',
        'division',
        'approved_by',
        'borrowed_at',
        'due_at',
        'requested_due_at',
        'extension_reason',
        'extension_status',
        'returned_at',
        'return_condition',
        'return_notes',
        'status',
        'notes',
        'rejection_reason',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'returned_quantity' => 'integer',
            'borrowed_at' => 'date:Y-m-d',
            'due_at' => 'date:Y-m-d',
            'requested_due_at' => 'date:Y-m-d',
            'returned_at' => 'datetime',
        ];
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }

    public function borrower(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
