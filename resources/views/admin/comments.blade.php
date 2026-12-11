@extends('layouts.app')

@section('title', 'Comments — CampusNotes Admin')

@section('content')
    <div class="container page">
        @include('admin._nav', ['title' => 'Comments', 'lead' => 'Hide comments that break the rules, restore them, or delete them for good.'])

        <nav class="segmented" aria-label="Filter comments">
            <a href="{{ route('admin.comments.index') }}" class="segmented__link" @if ($visibility === '') aria-current="page" @endif>All</a>
            <a href="{{ route('admin.comments.index', ['visibility' => 'visible']) }}" class="segmented__link" @if ($visibility === 'visible') aria-current="page" @endif>Visible</a>
            <a href="{{ route('admin.comments.index', ['visibility' => 'hidden']) }}" class="segmented__link" @if ($visibility === 'hidden') aria-current="page" @endif>Hidden</a>
        </nav>

        @forelse ($comments as $comment)
            <article class="panel comment-row">
                <div class="comment-row__body">
                    <p class="comment__meta">
                        <b>{{ $comment->user->name }}</b>
                        on <a href="{{ route('notes.show', $comment->resource_id) }}#comment-{{ $comment->id }}">{{ $comment->resource->title }}</a>
                        &middot; <time datetime="{{ $comment->created_at->toIso8601String() }}">{{ $comment->created_at->format('M j, Y g:i A') }}</time>
                        @if ($comment->isHidden())
                            <x-status-badge status="removed" label="Hidden" />
                        @endif
                    </p>
                    <p class="comment__text">{!! nl2br(e($comment->body)) !!}</p>
                </div>

                <div class="comment-row__actions">
                    <form method="POST" action="{{ route('admin.comments.update', $comment) }}">
                        @csrf
                        @method('PATCH')
                        @if ($comment->isHidden())
                            <x-button type="submit" name="action" value="restore" variant="secondary" size="sm" icon="eye">Restore</x-button>
                        @else
                            <x-button type="submit" name="action" value="hide" variant="secondary" size="sm" icon="eye-off">Hide</x-button>
                        @endif
                    </form>
                    <form method="POST" action="{{ route('admin.comments.destroy', $comment) }}" data-confirm="Delete this comment permanently?">
                        @csrf
                        @method('DELETE')
                        <x-button type="submit" variant="danger" size="sm" icon="trash">Delete</x-button>
                    </form>
                </div>
            </article>
        @empty
            <div class="empty-state">
                <span class="icon-tile icon-tile--violet"><x-icon name="message" /></span>
                <h2 class="empty-state__title">No comments here</h2>
                <p class="empty-state__text">Comments students post on notes appear in this list.</p>
            </div>
        @endforelse

        <x-pager :paginator="$comments" label="Comment pages" />
    </div>
@endsection
