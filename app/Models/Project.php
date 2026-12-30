<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Color;
use App\Enums\Priority;
use App\Models\Concerns\HasPriority;
use App\Models\Concerns\HasRecentViews;
use Database\Factories\ProjectFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Str;

/**
 * @property Color|null $color
 * @property Priority|null $priority
 */
class Project extends Model
{
    /** @use HasFactory<ProjectFactory> */
    use HasFactory;

    use HasPriority;
    use HasRecentViews;

    protected function casts(): array
    {
        return [
            'color' => Color::class,
            'priority' => Priority::class,
        ];
    }

    public static function booted(): void
    {
        static::creating(function (self $project): void {
            $project->slug = Str::slug($project->name);
        });

        static::updating(function (self $project): void {
            if ($project->isDirty('name')) {
                $project->slug = Str::slug($project->name);
            }
        });
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withPivot('role');
    }

    public function isAccessibleBy(User $user): bool
    {
        return $this->owner_id === $user->id
            || $this->users()->whereKey($user->id)->exists();
    }

    /**
     * @return HasMany<Ticket, $this>
     */
    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    /**
     * @return HasMany<Tag, $this>
     */
    public function tags(): HasMany
    {
        return $this->hasMany(Tag::class);
    }

    public function recentViews(): MorphMany
    {
        return $this->morphMany(RecentView::class, 'viewable');
    }

    /**
     * @return HasMany<Release, $this>
     */
    public function releases(): HasMany
    {
        return $this->hasMany(Release::class);
    }
}
