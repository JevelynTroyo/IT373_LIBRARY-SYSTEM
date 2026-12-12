<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Reservation extends Model
{
    protected $fillable = [
        'user_id', 'book_id', 'reserved_copy_id', 'status', 'hold_expires_at', 'notified_at',
    ];

    protected function casts(): array
    {
        return ['hold_expires_at' => 'datetime', 'notified_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    public function reservedCopy(): BelongsTo
    {
        return $this->belongsTo(BookCopy::class, 'reserved_copy_id');
    }
}
