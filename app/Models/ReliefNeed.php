<?php

namespace App\Models;

use App\Enums\ReliefCategory;
use App\Enums\RequestStatus;
use App\Enums\Urgency;
use Database\Factories\ReliefNeedFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'category', 'title', 'quantity', 'division', 'district', 'upazila', 'urgency', 'contact_phone', 'notes', 'status'])]
class ReliefNeed extends Model
{
    /** @use HasFactory<ReliefNeedFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'category' => ReliefCategory::class,
            'urgency' => Urgency::class,
            'status' => RequestStatus::class,
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
