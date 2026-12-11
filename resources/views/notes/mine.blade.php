@extends('layouts.app')

@section('title', 'My Uploads — CampusNotes')

@section('content')
    <div class="container page">
        <header class="page-head page-head--split">
            <div>
                <p class="eyebrow">My uploads</p>
                <h1 class="page-head__title">Notes you shared</h1>
                <p class="page-head__lead">Edit details, replace files or delete notes you uploaded.</p>
            </div>

            <x-button :href="route('notes.create')" icon="upload">Upload a Note</x-button>
        </header>

        @if ($resources->isNotEmpty())
            <p class="page__count">{{ $resources->total() }} {{ \Illuminate\Support\Str::plural('note', $resources->total()) }} uploaded.</p>

            <div class="notes-grid">
                @foreach ($resources as $resource)
                    <x-note-card :resource="$resource" show-status>
                        <x-slot:actions>
                            @if ($resource->open_reports_count > 0)
                                <span class="note-card__notice">{{ $resource->open_reports_count }} open {{ \Illuminate\Support\Str::plural('report', $resource->open_reports_count) }}</span>
                            @endif

                            @can('update', $resource)
                                <x-button :href="route('notes.edit', $resource)" variant="secondary" size="sm" icon="edit">Edit<span class="visually-hidden"> {{ $resource->title }}</span></x-button>
                            @endcan

                            <form method="POST" action="{{ route('notes.destroy', $resource) }}" data-confirm="Delete &quot;{{ $resource->title }}&quot; and its file? This cannot be undone.">
                                @csrf
                                @method('DELETE')
                                <x-button type="submit" variant="danger" size="sm" icon="trash">Delete<span class="visually-hidden"> {{ $resource->title }}</span></x-button>
                            </form>
                        </x-slot:actions>
                    </x-note-card>
                @endforeach
            </div>

            <x-pager :paginator="$resources" label="My uploads pages" />
        @else
            <div class="empty-state">
                <span class="icon-tile icon-tile--amber"><x-icon name="upload" /></span>
                <h2 class="empty-state__title">You haven't uploaded anything yet</h2>
                <p class="empty-state__text">Share lecture notes, a reviewer or a study guide, and it will appear here for you to manage.</p>
                <x-button :href="route('notes.create')" icon-end="arrow-right">Upload a Note</x-button>
            </div>
        @endif
    </div>
@endsection
