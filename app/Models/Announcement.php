<?php

namespace App\Models;

use App\Observers\AnnouncementObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\DB;

#[ObservedBy(AnnouncementObserver::class)]
class Announcement extends Model
{
    use HasFactory;

    /**
     * How long a freshly published announcement keeps its "New" highlight.
     */
    public const NEW_FOR_DAYS = 7;

    protected $fillable = [
        'title',
        'description',
        'image_path',
        'section_id',
        'author_id',
        'publish_date',
        'expiration_date',
        'is_pinned',
        'status',
    ];

    protected $casts = [
        'publish_date' => 'date',
        'expiration_date' => 'date',
        'is_pinned' => 'boolean',
    ];

    public function section()
    {
        return $this->belongsTo(Section::class);
    }

    public function author()
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function scopeVisible($query)
    {
        $today = now()->toDateString();

        return $query->where('status', 'published')
            ->whereDate('publish_date', '<=', $today)
            ->where(function ($query) use ($today) {
                $query->whereNull('expiration_date')
                    ->orWhereDate('expiration_date', '>=', $today);
            });
    }

    public function isSchoolWide(): bool
    {
        return is_null($this->section_id);
    }

    /**
     * Users who opened the announcement feed and therefore saw this post.
     */
    public function seenBy(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'announcement_user')
            ->withPivot('seen_at')
            ->withTimestamps();
    }

    /**
     * Whether the announcement should still carry the "New" highlight.
     * Guests only get the publish window; signed-in users also need it unseen.
     */
    public function isNewFor(?User $user = null): bool
    {
        if ($this->status !== 'published' || $this->created_at === null) {
            return false;
        }

        if ($this->created_at->lt(now()->subDays(self::NEW_FOR_DAYS))) {
            return false;
        }

        if (! $user) {
            return true;
        }

        $seen = $this->relationLoaded('seenBy')
            ? $this->seenBy->contains('id', $user->id)
            : $this->seenBy()->whereKey($user->id)->exists();

        return ! $seen;
    }

    /**
     * Remember that the user has seen these announcements. Safe to call more
     * than once: an announcement is only recorded the first time it is seen.
     *
     * @param  iterable<int|string>  $announcementIds
     */
    public static function markSeenBy(User $user, iterable $announcementIds): void
    {
        $ids = collect($announcementIds)->filter()->unique()->values();

        if ($ids->isEmpty()) {
            return;
        }

        $alreadySeen = $user->seenAnnouncements()
            ->whereIn('announcements.id', $ids->all())
            ->pluck('announcements.id');

        $now = now();
        $rows = $ids->diff($alreadySeen)->map(fn ($id): array => [
            'announcement_id' => (int) $id,
            'user_id' => $user->id,
            'seen_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ])->values()->all();

        if ($rows !== []) {
            DB::table('announcement_user')->insertOrIgnore($rows);
        }
    }
}
