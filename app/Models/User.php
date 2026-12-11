<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

/**
 * A CampusNotes account. "role" and "suspended_at" are deliberately not fillable:
 * only administrators (or the campusnotes:admin command) change them.
 */
#[Fillable(['name', 'email', 'password', 'program', 'year_level', 'theme', 'default_sort'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_STUDENT = 'student';

    public const ROLE_ADMIN = 'admin';

    /**
     * @var array<string, string>
     */
    public const ROLES = [
        self::ROLE_STUDENT => 'Student',
        self::ROLE_ADMIN => 'Administrator',
    ];

    /**
     * The year levels a student can pick, keyed by the value stored in year_level.
     *
     * @var array<string, string>
     */
    public const YEAR_LEVELS = [
        '1' => '1st year',
        '2' => '2nd year',
        '3' => '3rd year',
        '4' => '4th year',
        '5' => '5th year',
        'graduate' => 'Graduate',
    ];

    /**
     * The themes a user can pick in Settings.
     *
     * @var array<string, string>
     */
    public const THEMES = [
        'dark' => 'Dark',
        'light' => 'Light',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'suspended_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * The study resources this student has uploaded.
     *
     * @return HasMany<\App\Models\Resource, $this>
     */
    public function resources(): HasMany
    {
        return $this->hasMany(Resource::class);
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
     * Reports this user has filed.
     *
     * @return HasMany<Report, $this>
     */
    public function reports(): HasMany
    {
        return $this->hasMany(Report::class);
    }

    /**
     * The subjects picked under "Preferred subjects" in Settings.
     *
     * @return BelongsToMany<Subject, $this>
     */
    public function preferredSubjects(): BelongsToMany
    {
        return $this->belongsToMany(Subject::class)->withTimestamps();
    }

    /**
     * @param  Builder<User>  $query
     */
    public function scopeAdmins(Builder $query): void
    {
        $query->where('role', self::ROLE_ADMIN);
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isSuspended(): bool
    {
        return $this->suspended_at !== null;
    }

    /**
     * Whether this user has saved the given note.
     */
    public function hasBookmarked(Resource $resource): bool
    {
        return $this->bookmarks()->where('resource_id', $resource->id)->exists();
    }

    public function roleLabel(): string
    {
        return self::ROLES[$this->role] ?? ucfirst((string) $this->role);
    }

    /**
     * The theme to render pages with, falling back to dark for unexpected values.
     */
    public function preferredTheme(): string
    {
        return array_key_exists((string) $this->theme, self::THEMES) ? $this->theme : 'dark';
    }

    /**
     * The browse sort to use when the URL does not specify one.
     */
    public function preferredSort(): string
    {
        return array_key_exists((string) $this->default_sort, Resource::SORT_OPTIONS) ? $this->default_sort : 'newest';
    }

    /**
     * Up to two initials for the avatar, e.g. "Maya Reyes" becomes "MR".
     */
    public function initials(): string
    {
        return Str::of($this->name)
            ->explode(' ')
            ->filter()
            ->take(2)
            ->map(fn (string $part) => Str::upper(Str::substr($part, 0, 1)))
            ->implode('');
    }

    /**
     * A short description such as "2nd year · BS Computer Science", empty when neither is set.
     */
    public function studentSummary(): string
    {
        return collect([
            self::YEAR_LEVELS[$this->year_level] ?? null,
            $this->program,
        ])->filter()->implode(' · ');
    }
}
