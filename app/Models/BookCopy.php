<?php

namespace App\Models;

use App\Enums\CopyStatus;
use App\Enums\LoanStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class BookCopy extends Model
{
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'book_id',
        'copy_code',
        'shelf_location',
        'status',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => CopyStatus::class,
        ];
    }

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    public function loans(): HasMany
    {
        return $this->hasMany(Loan::class);
    }

    /** The loan currently holding this copy, if any. */
    public function activeLoan(): HasOne
    {
        return $this->hasOne(Loan::class)->whereIn('status', LoanStatus::openValues())->latestOfMany();
    }

    public function isAvailable(): bool
    {
        return $this->status === CopyStatus::Available;
    }
}
