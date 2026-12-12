<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class BookCopy extends Model
{
    protected $fillable = ['book_id', 'barcode', 'status', 'location'];

    protected static function booted(): void
    {
        static::creating(function (BookCopy $copy): void {
            $copy->barcode ??= 'LIB'.Str::upper(Str::random(10));
        });
    }

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    public function loans(): HasMany
    {
        return $this->hasMany(Loan::class);
    }

    public function currentLoan(): ?Loan
    {
        return $this->loans()->whereNull('returned_at')->latest()->first();
    }
}
