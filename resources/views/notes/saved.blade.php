@extends('layouts.app')

@section('title', 'Saved Notes — CampusNotes')

@section('content')
    <div class="container page">
        <header class="page-head">
            <p class="eyebrow">Saved</p>
            <h1 class="page-head__title">Saved notes</h1>
            <p class="page-head__lead">Notes you bookmarked, most recently saved first.</p>
        </header>

        @if ($resources->isNotEmpty())
            <p class="page__count">{{ $resources->total() }} saved {{ \Illuminate\Support\Str::plural('note', $resources->total()) }}.</p>

            <div class="notes-grid">
                @foreach ($resources as $resource)
                    <x-note-card :resource="$resource">
                        <x-slot:actions>
                            <form method="POST" action="{{ route('bookmarks.destroy', $resource) }}">
                                @csrf
                                @method('DELETE')
                                <x-button type="submit" variant="secondary" size="sm" icon="bookmark-filled">Unsave<span class="visually-hidden"> {{ $resource->title }}</span></x-button>
                            </form>
                        </x-slot:actions>
                    </x-note-card>
                @endforeach
            </div>

            <x-pager :paginator="$resources" label="Saved notes pages" />
        @else
            <div class="empty-state">
                <span class="icon-tile icon-tile--violet"><x-icon name="bookmark" /></span>
                <h2 class="empty-state__title">No saved notes yet</h2>
                <p class="empty-state__text">Open a note and choose Save to keep it here for your next study session.</p>
                <x-button :href="route('notes.index')" icon-end="arrow-right">Browse Notes</x-button>
            </div>
        @endif
    </div>
@endsection
