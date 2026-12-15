<?php

namespace App\Models;

use App\Enums\LoanStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

class Loan extends Model
{
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'book_copy_id',
        'processed_by',
        'status',
        'requested_at',
        'borrowed_at',
        'due_date',
        'returned_at',
        'renewal_count',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => LoanStatus::class,
            'requested_at' => 'datetime',
            'borrowed_at' => 'datetime',
            'due_date' => 'date',
            'returned_at' => 'datetime',
            'renewal_count' => 'integer',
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

    public function processedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }

    public function fine(): HasOne
    {
        return $this->hasOne(Fine::class);
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereIn('status', LoanStatus::openValues());
    }

    public function isOpen(): bool
    {
        return $this->status->isOpen();
    }

    public function isOverdue(?Carbon $on = null): bool
    {
        if (! $this->due_date || $this->returned_at) {
            return false;
        }

        return ($on ?? now())->toDateString() > $this->due_date->toDateString();
    }

    /** Whole days past the due date; 0 when on time. */
    public function daysOverdue(?Carbon $on = null): int
    {
        if (! $this->due_date) {
            return 0;
        }

        $reference = ($on ?? now())->copy()->startOfDay();
        $due = $this->due_date->copy()->startOfDay();

        return max(0, (int) $due->diffInDays($reference, false));
    }

    public function daysUntilDue(?Carbon $on = null): int
    {
        if (! $this->due_date) {
            return 0;
        }

        return (int) ($on ?? now())->copy()->startOfDay()->diffInDays($this->due_date->copy()->startOfDay(), false);
    }

    public function canBeRenewed(LibrarySetting $settings, ?Carbon $on = null): bool
    {
        return $this->status === LoanStatus::Active
            && $this->renewal_count < $settings->max_renewals
            && ! $this->isOverdue($on);
    }
}
