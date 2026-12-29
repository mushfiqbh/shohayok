<?php

namespace App\Models;

use App\Enums\BloodGroup;
use Database\Factories\DonorFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'name', 'phone', 'blood_group', 'division', 'district', 'upazila', 'latitude', 'longitude', 'last_donated_at', 'is_available'])]
class Donor extends Model
{
    /** @use HasFactory<DonorFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'blood_group' => BloodGroup::class,
            'last_donated_at' => 'date',
            'is_available' => 'boolean',
            'latitude' => 'float',
            'longitude' => 'float',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeAvailable(Builder $query): Builder
    {
        return $query->where('is_available', true);
    }

    /** A donor can give again 90 days after the last donation. */
    public function isEligibleToday(): bool
    {
        return $this->last_donated_at === null
            || $this->last_donated_at->lte(now()->subDays(90));
    }
}
