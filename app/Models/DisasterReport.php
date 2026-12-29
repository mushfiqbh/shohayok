<?php

namespace App\Models;

use App\Enums\ApprovalStatus;
use App\Enums\ReportSeverity;
use Database\Factories\DisasterReportFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

#[Fillable(['user_id', 'title', 'description', 'severity', 'division', 'district', 'upazila', 'latitude', 'longitude', 'image_path', 'status', 'reviewed_by', 'reviewed_at', 'rejection_reason'])]
class DisasterReport extends Model
{
    /** @use HasFactory<DisasterReportFactory> */
    use HasFactory;

    protected $appends = ['image_url'];

    protected function casts(): array
    {
        return [
            'severity' => ReportSeverity::class,
            'status' => ApprovalStatus::class,
            'latitude' => 'float',
            'longitude' => 'float',
            'reviewed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<User, $this> */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /** Only approved reports are visible to the public map. */
    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('status', ApprovalStatus::Approved);
    }

    public function getImageUrlAttribute(): ?string
    {
        if (! $this->image_path) {
            return null;
        }

        // Bundled demo images live in public/images; uploads live on the public disk.
        if (str_starts_with($this->image_path, 'images/')) {
            return asset($this->image_path);
        }

        return Storage::disk('public')->url($this->image_path);
    }
}
