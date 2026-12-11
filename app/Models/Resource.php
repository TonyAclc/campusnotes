<?php

namespace App\Models;

use Database\Factories\ResourceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * A study resource (lecture notes, a reviewer or a study guide) shared by a student.
 * The uploaded file lives on the private uploads disk; file_path is relative to that disk.
 *
 * Moderation statuses:
 *  - published:    listed in browse and search; any signed-in student can open, preview and download it.
 *  - under_review: hidden from browse and search while an administrator looks at it; only the
 *                  uploader and administrators can open, preview or download it, and the uploader can still edit it.
 *  - removed:      taken down by an administrator; hidden like under_review, and the uploader can
 *                  no longer edit or replace it (they can still delete it).
 */
#[Fillable(['course_id', 'title', 'kind', 'description', 'file_path', 'file_name', 'file_type', 'mime_type', 'file_size'])]
class Resource extends Model
{
    /** @use HasFactory<ResourceFactory> */
    use HasFactory;

    public const STATUS_PUBLISHED = 'published';

    public const STATUS_UNDER_REVIEW = 'under_review';

    public const STATUS_REMOVED = 'removed';

    /**
     * The moderation statuses, keyed by the value stored in resources.status.
     *
     * @var array<string, string>
     */
    public const STATUSES = [
        self::STATUS_PUBLISHED => 'Published',
        self::STATUS_UNDER_REVIEW => 'Under review',
        self::STATUS_REMOVED => 'Removed',
    ];

    /**
     * The sort options offered on the browse page, keyed by query-string value.
     *
     * @var array<string, string>
     */
    public const SORT_OPTIONS = [
        'newest' => 'Newest first',
        'oldest' => 'Oldest first',
        'most-saved' => 'Most saved',
        'highest-rated' => 'Highest rated',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'file_size' => 'integer',
            'moderated_at' => 'datetime',
        ];
    }

    /**
     * The student who uploaded the resource.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Course, $this>
     */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /**
     * The administrator who last changed the moderation status.
     *
     * @return BelongsTo<User, $this>
     */
    public function moderator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'moderated_by');
    }

    /**
     * @return HasMany<Bookmark, $this>
     */
    public function bookmarks(): HasMany
    {
        return $this->hasMany(Bookmark::class);
    }

    /**
     * @return HasMany<Rating, $this>
     */
    public function ratings(): HasMany
    {
        return $this->hasMany(Rating::class);
    }

    /**
     * @return HasMany<Comment, $this>
     */
    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    /**
     * @return HasMany<Report, $this>
     */
    public function reports(): HasMany
    {
        return $this->hasMany(Report::class);
    }

    /**
     * Only notes that are visible in the library.
     *
     * @param  Builder<\App\Models\Resource>  $query
     */
    public function scopePublished(Builder $query): void
    {
        $query->where('status', self::STATUS_PUBLISHED);
    }

    /**
     * Add the saved count, rating count and average rating used by cards, sorting and the detail page.
     *
     * @param  Builder<\App\Models\Resource>  $query
     */
    public function scopeWithEngagement(Builder $query): void
    {
        $query->withCount(['bookmarks', 'ratings'])->withAvg('ratings', 'score');
    }

    /**
     * Match the title or the course code, e.g. "graphs" or "CS 2100".
     *
     * @param  Builder<\App\Models\Resource>  $query
     */
    public function scopeSearch(Builder $query, ?string $term): void
    {
        $term = trim((string) $term);

        if ($term === '') {
            return;
        }

        // "!" escapes LIKE wildcards the same way on SQLite and MySQL, so "%" and "_" are matched literally.
        $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $term).'%';

        $query->where(function (Builder $query) use ($pattern) {
            $query->whereRaw("title like ? escape '!'", [$pattern])
                ->orWhereHas('course', fn (Builder $course) => $course->whereRaw("code like ? escape '!'", [$pattern]));
        });
    }

    /**
     * Limit to one subject, identified by its slug.
     *
     * @param  Builder<\App\Models\Resource>  $query
     */
    public function scopeInSubject(Builder $query, ?string $subjectSlug): void
    {
        if (blank($subjectSlug)) {
            return;
        }

        $query->whereHas('course.subject', fn (Builder $subject) => $subject->where('slug', $subjectSlug));
    }

    /**
     * Apply one of the browse page's sort options, newest first by default.
     * "most-saved" and "highest-rated" need the counts from scopeWithEngagement().
     *
     * @param  Builder<\App\Models\Resource>  $query
     */
    public function scopeSortedBy(Builder $query, ?string $sort): void
    {
        match ($sort) {
            'oldest' => $query->orderBy('created_at')->orderBy('id'),
            'most-saved' => $query->orderByDesc('bookmarks_count')->orderByDesc('created_at')->orderByDesc('id'),
            'highest-rated' => $query->orderByRaw('coalesce(ratings_avg_score, 0) desc')
                ->orderByDesc('ratings_count')
                ->orderByDesc('created_at')
                ->orderByDesc('id'),
            default => $query->orderByDesc('created_at')->orderByDesc('id'),
        };
    }

    /**
     * Whether the note is listed in the library.
     */
    public function isPublished(): bool
    {
        return $this->status === self::STATUS_PUBLISHED;
    }

    /**
     * The human label for the moderation status, e.g. "Under review".
     */
    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst($this->status);
    }

    /**
     * The human label for the stored kind, e.g. "Lecture notes".
     */
    public function kindLabel(): string
    {
        return config('campusnotes.kinds.'.$this->kind, ucfirst(str_replace('-', ' ', $this->kind)));
    }

    /**
     * Whether the browser can show the file inline (PDFs, images and plain text).
     */
    public function isPreviewable(): bool
    {
        return in_array(strtolower($this->file_type), config('campusnotes.uploads.previewable'), true);
    }

    /**
     * Whether the file is an image, so the detail page can use <img> rather than an embedded frame.
     */
    public function isImage(): bool
    {
        return str_starts_with($this->mime_type, 'image/');
    }

    /**
     * Whether the stored file is still on the uploads disk.
     */
    public function fileExists(): bool
    {
        return Storage::disk(config('campusnotes.uploads.disk'))->exists($this->file_path);
    }

    /**
     * Delete the record (and, by cascade, its bookmarks, ratings, comments and reports), then the stored file.
     * The record goes first: if that fails nothing is lost, and a file that cannot be removed is only logged.
     */
    public function deleteWithFile(): void
    {
        $path = $this->file_path;
        $disk = Storage::disk(config('campusnotes.uploads.disk'));

        DB::transaction(fn () => $this->delete());

        if ($disk->exists($path) && ! $disk->delete($path)) {
            Log::warning('A deleted note left its file behind on the uploads disk.', ['path' => $path]);
        }
    }

    /**
     * The average rating rounded to one decimal, or null when nobody has rated it.
     * Requires scopeWithEngagement() (or loadAvg) to have run.
     */
    public function averageRating(): ?float
    {
        $average = $this->ratings_avg_score ?? null;

        return $average === null ? null : round((float) $average, 1);
    }

    /**
     * The file size for display, e.g. "1.2 MB".
     */
    public function readableFileSize(): string
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        $size = (float) $this->file_size;
        $unit = 0;

        while ($size >= 1024 && $unit < count($units) - 1) {
            $size /= 1024;
            $unit++;
        }

        return ($unit === 0 ? (string) (int) $size : rtrim(rtrim(number_format($size, 1), '0'), '.')).' '.$units[$unit];
    }
}
