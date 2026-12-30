<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Status;
use App\Models\Concerns\HasRecentViews;
use Database\Factories\ReleaseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property Carbon|null $start_date
 * @property Carbon|null $due_date
 * @property Carbon|null $completed_at
 * @property Status $status
 */
class Release extends Model
{
    /** @use HasFactory<ReleaseFactory> */
    use HasFactory;

    use HasRecentViews;

    protected function casts(): array
    {
        return [
            'status' => Status::class,
            'start_date' => 'date',
            'due_date' => 'date',
            'completed_at' => 'datetime',
        ];
    }

    public static function booted(): void
    {
        static::creating(function (self $release): void {
            $release->slug = $release->uniqueSlug();
        });

        static::updating(function (self $release): void {
            if ($release->isDirty('name')) {
                $release->slug = $release->uniqueSlug();
            }
        });
    }

    /**
     * Dots become hyphens, so v1.10 and v11.0 stay different. Names that still
     * end up with the same slug in a project get a number.
     */
    private function uniqueSlug(): string
    {
        $base = Str::slug(str_replace('.', '-', $this->name)) ?: 'release';
        $slug = $base;
        $suffix = 2;

        while (self::query()
            ->where('project_id', $this->project_id)
            ->where('slug', $slug)
            ->whereKeyNot($this->getKey())
            ->exists()
        ) {
            $slug = "{$base}-{$suffix}";
            $suffix++;
        }

        return $slug;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * @return HasMany<Ticket, $this>
     */
    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }
}
