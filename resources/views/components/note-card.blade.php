@props(['resource', 'preferred' => false, 'showStatus' => false])

@php($tone = $resource->course->subject->tone())

<article {{ $attributes->merge(['class' => 'note-card note-card--link']) }} data-subject="{{ $resource->course->subject->slug }}">
    <div class="note-card__top">
        <p class="note-card__course">
            {{ $resource->course->code }}
            <span>&middot; {{ $resource->course->name }}</span>
        </p>
        <span class="badge badge--{{ strtolower($resource->file_type) }}">
            <span class="visually-hidden">File type:</span>
            {{ $resource->file_type }}
        </span>
    </div>

    <p class="note-card__kind">
        {{ $resource->kindLabel() }}
        @if ($preferred)
            <span class="note-card__flag">Your subject</span>
        @endif
        @if ($showStatus && ! $resource->isPublished())
            <x-status-badge :status="$resource->status" :label="$resource->statusLabel()" />
        @endif
    </p>
    <h3 class="note-card__title">
        <a href="{{ route('notes.show', $resource) }}" class="note-card__link">{{ $resource->title }}</a>
    </h3>
    <p class="note-card__preview">{{ \Illuminate\Support\Str::limit($resource->description, 160) }}</p>

    <p class="note-card__stats">
        <x-rating-summary :average="$resource->averageRating()" :count="(int) ($resource->ratings_count ?? 0)" />
        <span class="note-card__saves">
            <x-icon name="bookmark" />
            {{ (int) ($resource->bookmarks_count ?? 0) }} saved
        </span>
    </p>

    <div class="note-card__divider" aria-hidden="true"></div>

    <div class="note-card__foot">
        <span @class(['avatar', 'avatar--'.$tone => $tone !== 'blue']) aria-hidden="true">
            {{ $resource->user->initials() }}
        </span>
        <p class="note-card__author">
            <b><span class="visually-hidden">Shared by</span> {{ $resource->user->name }}</b>
            <small>
                <time datetime="{{ $resource->created_at->toIso8601String() }}">{{ $resource->created_at->format('M j, Y') }}</time>
            </small>
        </p>
        <span class="note-card__length">{{ $resource->readableFileSize() }}</span>
    </div>

    @isset($actions)
        <div class="note-card__actions">
            {{ $actions }}
        </div>
    @endisset
</article>
