<?php

namespace App\Models;

use App\Enums\ApprovalStatus;
use App\Enums\Availability;
use Database\Factories\VolunteerProfileFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'skills', 'division', 'district', 'upazila', 'availability', 'motivation', 'status', 'reviewed_by', 'reviewed_at', 'rejection_reason'])]
class VolunteerProfile extends Model
{
    /** @use HasFactory<VolunteerProfileFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'skills' => 'array',
            'availability' => Availability::class,
            'status' => ApprovalStatus::class,
            'reviewed_at' => 'datetime',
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
    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('status', ApprovalStatus::Approved);
    }
}
