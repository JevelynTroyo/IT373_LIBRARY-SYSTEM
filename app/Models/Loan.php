<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Loan extends Model
{
    protected $fillable = [
        'user_id', 'book_copy_id', 'checked_out_by', 'due_at', 'returned_at',
        'renewal_count', 'fine_amount', 'fine_paid_at',
        'reminder_sent_at', 'overdue_notice_sent_at',
    ];

    protected function casts(): array
    {
        return [
            'due_at' => 'datetime',
            'returned_at' => 'datetime',
            'fine_paid_at' => 'datetime',
            'reminder_sent_at' => 'datetime',
            'overdue_notice_sent_at' => 'datetime',
            'fine_amount' => 'decimal:2',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function bookCopy(): BelongsTo
    {
        return $this->belongsTo(BookCopy::class);
    }

    public function checkedOutBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'checked_out_by');
    }
}
