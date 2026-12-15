<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LibrarySetting extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'max_active_loans',
        'loan_duration_days',
        'renewal_duration_days',
        'max_renewals',
        'fine_per_day',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'max_active_loans' => 'integer',
            'loan_duration_days' => 'integer',
            'renewal_duration_days' => 'integer',
            'max_renewals' => 'integer',
            'fine_per_day' => 'decimal:2',
        ];
    }

    /** The single active policy row, created with defaults on first use. */
    public static function current(): self
    {
        return static::query()->firstOrCreate([], [
            'max_active_loans' => 2,
            'loan_duration_days' => 7,
            'renewal_duration_days' => 3,
            'max_renewals' => 1,
            'fine_per_day' => 1000,
        ]);
    }
}
