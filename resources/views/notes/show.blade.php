@extends('layouts.app')

@section('title', $resource->title.' — CampusNotes')
@section('description', \Illuminate\Support\Str::limit($resource->description, 150))

@section('content')
    @php
        $tone = $resource->course->subject->tone();
        $commentErrors = $errors->getBag('comment');
        $reportErrors = $errors->getBag('report');
    @endphp

    <div class="container page">
        <a href="{{ $resource->isPublished() ? route('notes.index') : route('notes.mine') }}" class="page__back">
            <x-icon name="arrow-left" />
            {{ $resource->isPublished() ? 'Back to notes' : 'Back to my uploads' }}
        </a>

        @unless ($resource->isPublished())
            <x-notice tone="preview" class="page__notice" role="note">
                <strong>{{ $resource->statusLabel() }}.</strong>
                {{ $resource->status === \App\Models\Resource::STATUS_REMOVED
                    ? 'An administrator removed this note from the library. Only the uploader and administrators can see it.'
                    : 'An administrator is reviewing this note, so it is hidden from the library. Only the uploader and administrators can see it.' }}
                @if ($resource->moderation_note)
                    Administrator's note: “{{ $resource->moderation_note }}”
                @endif
            </x-notice>
        @endunless

        <div class="note-detail">
            <article class="note-detail__main">
                <header class="page-head">
                    <p class="note-detail__course">
                        {{ $resource->course->code }}
                        <span>&middot; {{ $resource->course->name }}</span>
                    </p>
                    <h1 class="page-head__title">{{ $resource->title }}</h1>
                    <p class="note-detail__kind">{{ $resource->kindLabel() }} &middot; {{ $resource->course->subject->name }}</p>
                </header>

                <div class="note-detail__description">
                    {!! nl2br(e($resource->description)) !!}
                </div>

                {{-- Preview -------------------------------------------------- --}}
                <section class="note-preview" aria-labelledby="preview-title">
                    <h2 class="note-preview__title" id="preview-title">Preview</h2>

                    @if (! $fileExists)
                        <x-notice tone="error">
                            The file for this note is missing, so it can't be previewed or downloaded. Report the note if you need it restored.
                        </x-notice>
                    @elseif ($resource->isPreviewable() && $resource->isImage())
                        <img
                            class="note-preview__image"
                            src="{{ route('notes.preview', $resource) }}"
                            alt="Preview of {{ $resource->file_name }}"
                            loading="lazy"
                        >
                    @elseif ($resource->isPreviewable())
                        <iframe
                            class="note-preview__frame"
                            src="{{ route('notes.preview', $resource) }}"
                            title="Preview of {{ $resource->file_name }}"
                            loading="lazy"
                        ></iframe>
                    @else
                        <x-notice tone="info">
                            {{ $resource->file_type }} files can't be previewed in the browser. Download the file to open it.
                        </x-notice>
                    @endif
                </section>

                {{-- Rating --------------------------------------------------- --}}
                <section class="note-section" id="rating" aria-labelledby="rating-title">
                    <div class="note-section__head">
                        <h2 class="note-section__title" id="rating-title">Rating</h2>
                        <x-rating-summary :average="$resource->averageRating()" :count="$resource->ratings_count" />
                    </div>

                    @can('rate', $resource)
                        <form class="rating-form" method="POST" action="{{ route('ratings.update', $resource) }}">
                            @csrf
                            @method('PUT')

                            <fieldset class="rating-form__stars">
                                <legend class="choice-group__legend">{{ $userRating ? 'Your rating (you can change it)' : 'Rate this note' }}</legend>

                                <div class="star-input">
                                    @for ($score = \App\Models\Rating::MAX_SCORE; $score >= \App\Models\Rating::MIN_SCORE; $score--)
                                        <input
                                            class="star-input__radio visually-hidden"
                                            type="radio"
                                            id="score-{{ $score }}"
                                            name="score"
                                            value="{{ $score }}"
                                            @checked((int) old('score', $userRating) === $score)
                                            required
                                        >
                                        <label class="star-input__label" for="score-{{ $score }}" title="{{ $score }} {{ \Illuminate\Support\Str::plural('star', $score) }}">
                                            <x-icon name="star-filled" />
                                            <span class="visually-hidden">{{ $score }} {{ \Illuminate\Support\Str::plural('star', $score) }}</span>
                                        </label>
                                    @endfor
                                </div>
                            </fieldset>

                            <x-button type="submit" variant="secondary" size="sm">{{ $userRating ? 'Update Rating' : 'Save Rating' }}</x-button>
                        </form>

                        @error('score')
                            <p class="field__error" role="alert">{{ $message }}</p>
                        @enderror

                        @if ($userRating)
                            <form method="POST" action="{{ route('ratings.destroy', $resource) }}" class="rating-form__remove">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="link-button">Remove my {{ $userRating }}-star rating</button>
                            </form>
                        @endif
                    @elseif ($resource->user_id === auth()->id())
                        <p class="note-section__hint">You can't rate your own note.</p>
                    @endcan
                </section>

                {{-- Comments ------------------------------------------------- --}}
                <section class="note-section" id="comments" aria-labelledby="comments-title">
                    <div class="note-section__head">
                        <h2 class="note-section__title" id="comments-title">Comments <span class="note-section__count">({{ $comments->count() }})</span></h2>
                    </div>

                    @if ($comments->isEmpty())
                        <p class="note-section__hint">No comments yet.{{ auth()->user()->can('comment', $resource) ? ' Start the conversation below.' : '' }}</p>
                    @else
                        <ol class="comments">
                            @foreach ($comments as $comment)
                                @php($editBag = $errors->getBag('comment_'.$comment->id))
                                <li class="comment" id="comment-{{ $comment->id }}">
                                    <span class="avatar" aria-hidden="true">{{ $comment->user->initials() }}</span>
                                    <div class="comment__body">
                                        <p class="comment__meta">
                                            <b>{{ $comment->user->name }}</b>
                                            @if ($comment->user_id === $resource->user_id)
                                                <span class="comment__tag">Uploader</span>
                                            @endif
                                            <time datetime="{{ $comment->created_at->toIso8601String() }}">{{ $comment->created_at->format('M j, Y g:i A') }}</time>
                                            @if ($comment->wasEdited())
                                                <span>&middot; edited</span>
                                            @endif
                                            @if ($comment->isHidden())
                                                <x-status-badge status="removed" label="Hidden by an administrator" />
                                            @endif
                                        </p>
                                        <p class="comment__text">{!! nl2br(e($comment->body)) !!}</p>

                                        <div class="comment__actions">
                                            @can('update', $comment)
                                                <details class="disclosure" @if ($editBag->any()) open @endif>
                                                    <summary class="link-button">Edit</summary>
                                                    <form method="POST" action="{{ route('comments.update', $comment) }}" class="comment-form">
                                                        @csrf
                                                        @method('PUT')
                                                        <x-field label="Edit your comment" for="comment-body-{{ $comment->id }}" :error="$editBag->first('body')">
                                                            <textarea
                                                                class="field__input field__textarea field__textarea--short"
                                                                id="comment-body-{{ $comment->id }}"
                                                                name="body"
                                                                maxlength="{{ $commentMaxLength }}"
                                                                aria-describedby="comment-body-{{ $comment->id }}-error"
                                                                @if ($editBag->has('body')) aria-invalid="true" @endif
                                                                required
                                                            >{{ $editBag->any() ? old('body') : $comment->body }}</textarea>
                                                        </x-field>
                                                        <x-button type="submit" size="sm">Save Comment</x-button>
                                                    </form>
                                                </details>
                                            @endcan

                                            @can('delete', $comment)
                                                <form method="POST" action="{{ route('comments.destroy', $comment) }}" data-confirm="Delete this comment? This cannot be undone.">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="link-button link-button--danger">Delete</button>
                                                </form>
                                            @endcan
                                        </div>
                                    </div>
                                </li>
                            @endforeach
                        </ol>
                    @endif

                    @can('comment', $resource)
                        <form method="POST" action="{{ route('comments.store', $resource) }}" class="comment-form">
                            @csrf
                            <x-field label="Add a comment" for="comment-body" :hint="'Up to '.number_format($commentMaxLength).' characters. Be kind and helpful.'" :error="$commentErrors->first('body')">
                                <textarea
                                    class="field__input field__textarea field__textarea--short"
                                    id="comment-body"
                                    name="body"
                                    maxlength="{{ $commentMaxLength }}"
                                    aria-describedby="comment-body-hint comment-body-error"
                                    @if ($commentErrors->has('body')) aria-invalid="true" @endif
                                    required
                                >{{ $commentErrors->any() ? old('body') : '' }}</textarea>
                            </x-field>
                            <x-button type="submit" icon="message">Post Comment</x-button>
                        </form>
                    @endcan
                </section>
            </article>

            <aside class="note-detail__side" aria-label="File details and actions">
                <div class="frame">
                    <div class="frame__panel note-facts">
                        @if ($fileExists)
                            <x-button :href="route('notes.download', $resource)" size="lg" class="btn--block" icon="download">Download {{ $resource->file_type }}</x-button>
                        @else
                            <span class="btn btn--primary btn--lg btn--block" aria-disabled="true">File unavailable</span>
                        @endif

                        @if ($isBookmarked)
                            <form method="POST" action="{{ route('bookmarks.destroy', $resource) }}">
                                @csrf
                                @method('DELETE')
                                <x-button type="submit" variant="secondary" class="btn--block" icon="bookmark-filled" aria-pressed="true">Saved — Unsave</x-button>
                            </form>
                        @elseif (auth()->user()->can('bookmark', $resource))
                            <form method="POST" action="{{ route('bookmarks.store', $resource) }}">
                                @csrf
                                <x-button type="submit" variant="secondary" class="btn--block" icon="bookmark" aria-pressed="false">Save for Later</x-button>
                            </form>
                        @endif

                        <dl class="note-facts__list">
                            <div>
                                <dt>File</dt>
                                <dd class="note-facts__file">{{ $resource->file_name }}</dd>
                            </div>
                            <div>
                                <dt>Size</dt>
                                <dd>{{ $resource->readableFileSize() }}</dd>
                            </div>
                            <div>
                                <dt>Uploaded</dt>
                                <dd><time datetime="{{ $resource->created_at->toIso8601String() }}">{{ $resource->created_at->format('F j, Y') }}</time></dd>
                            </div>
                            <div>
                                <dt>Saved by</dt>
                                <dd>{{ $resource->bookmarks_count }} {{ \Illuminate\Support\Str::plural('student', $resource->bookmarks_count) }}</dd>
                            </div>
                            <div>
                                <dt>Rating</dt>
                                <dd>{{ $resource->ratings_count > 0 ? number_format($resource->averageRating(), 1).' / 5 ('.$resource->ratings_count.')' : 'Not rated yet' }}</dd>
                            </div>
                            @unless ($resource->isPublished())
                                <div>
                                    <dt>Status</dt>
                                    <dd><x-status-badge :status="$resource->status" :label="$resource->statusLabel()" /></dd>
                                </div>
                            @endunless
                        </dl>

                        <div class="note-facts__author">
                            <span @class(['avatar', 'avatar--'.$tone => $tone !== 'blue']) aria-hidden="true">{{ $resource->user->initials() }}</span>
                            <p>
                                <small>Shared by</small>
                                <b>{{ $resource->user->name }}</b>
                                @if ($resource->user->studentSummary() !== '')
                                    <small>{{ $resource->user->studentSummary() }}</small>
                                @endif
                            </p>
                        </div>

                        @if (auth()->user()->can('update', $resource) || auth()->user()->can('delete', $resource))
                            <div class="note-facts__owner">
                                @can('update', $resource)
                                    <x-button :href="route('notes.edit', $resource)" variant="secondary" size="sm" icon="edit">Edit or Replace File</x-button>
                                @endcan
                                @can('delete', $resource)
                                    <form method="POST" action="{{ route('notes.destroy', $resource) }}" data-confirm="Delete this note and its file? This cannot be undone.">
                                        @csrf
                                        @method('DELETE')
                                        <x-button type="submit" variant="danger" size="sm" icon="trash">Delete Note</x-button>
                                    </form>
                                @endcan
                            </div>
                        @endif

                        @if ($hasOpenReport)
                            <p class="note-facts__reported"><x-icon name="flag" /> You reported this note. An administrator will review it.</p>
                        @elseif (auth()->user()->can('report', $resource))
                            <details class="disclosure report-box" @if ($reportErrors->any()) open @endif>
                                <summary class="link-button"><x-icon name="flag" /> Report this note</summary>

                                <form method="POST" action="{{ route('reports.store', $resource) }}" class="report-form">
                                    @csrf
                                    <x-field label="Reason" for="report-reason" :error="$reportErrors->first('reason')">
                                        <select
                                            class="field__select"
                                            id="report-reason"
                                            name="reason"
                                            aria-describedby="report-reason-error"
                                            @if ($reportErrors->has('reason')) aria-invalid="true" @endif
                                            required
                                        >
                                            <option value="">Choose a reason</option>
                                            @foreach ($reportReasons as $value => $label)
                                                <option value="{{ $value }}" @selected($reportErrors->any() && old('reason') === $value)>{{ $label }}</option>
                                            @endforeach
                                        </select>
                                        <x-icon name="chevron-down" class="field__select-icon" />
                                    </x-field>

                                    <x-field label="Explanation (optional)" for="report-details" hint="Required when the reason is “Something else”." :error="$reportErrors->first('details')">
                                        <textarea
                                            class="field__input field__textarea field__textarea--short"
                                            id="report-details"
                                            name="details"
                                            maxlength="1000"
                                            aria-describedby="report-details-hint report-details-error"
                                            @if ($reportErrors->has('details')) aria-invalid="true" @endif
                                        >{{ $reportErrors->any() ? old('details') : '' }}</textarea>
                                    </x-field>

                                    <x-button type="submit" variant="danger" size="sm" icon="flag">Send Report</x-button>
                                </form>
                            </details>
                        @endif
                    </div>
                </div>
            </aside>
        </div>
    </div>
@endsection
