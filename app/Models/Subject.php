<?php

namespace App\Models;

use Database\Factories\SubjectFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

#[Fillable(['slug', 'name'])]
class Subject extends Model
{
    /** @use HasFactory<SubjectFactory> */
    use HasFactory;

    /**
     * The accent colours used by cards and avatars, assigned to subjects in turn.
     */
    private const TONES = ['blue', 'violet', 'amber'];

    /**
     * @return HasMany<Course, $this>
     */
    public function courses(): HasMany
    {
        return $this->hasMany(Course::class);
    }

    /**
     * @return HasManyThrough<\App\Models\Resource, Course, $this>
     */
    public function resources(): HasManyThrough
    {
        return $this->hasManyThrough(Resource::class, Course::class);
    }

    /**
     * The accent colour for this subject's cards, so one subject always looks the same.
     */
    public function tone(): string
    {
        return self::TONES[($this->id ?? 0) % count(self::TONES)];
    }
}
