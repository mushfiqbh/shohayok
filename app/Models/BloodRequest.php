<?php

namespace App\Models;

use App\Enums\BloodGroup;
use App\Enums\RequestStatus;
use App\Enums\Urgency;
use Database\Factories\BloodRequestFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'patient_name', 'blood_group', 'units', 'division', 'district', 'upazila', 'hospital', 'contact_phone', 'needed_by', 'urgency', 'status', 'notes'])]
class BloodRequest extends Model
{
    /** @use HasFactory<BloodRequestFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'blood_group' => BloodGroup::class,
            'urgency' => Urgency::class,
            'status' => RequestStatus::class,
            'needed_by' => 'date',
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
    public function scopeOpen(Builder $query): Builder
    {
        return $query->where('status', RequestStatus::Open);
    }
}
