<?php

namespace App\Models;

use App\Enums\OfferStatus;
use App\Enums\ReliefCategory;
use Database\Factories\ReliefOfferFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'category', 'title', 'quantity', 'division', 'district', 'upazila', 'contact_phone', 'notes', 'status'])]
class ReliefOffer extends Model
{
    /** @use HasFactory<ReliefOfferFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'category' => ReliefCategory::class,
            'status' => OfferStatus::class,
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
