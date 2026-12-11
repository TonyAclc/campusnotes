@extends('layouts.app')

@section('title', 'Browse Notes — CampusNotes')
@section('description', 'Browse lecture notes, reviewers and study guides shared by your classmates.')

@section('content')
    @php($preferredSlugs = $preferredSubjects->pluck('slug')->all())

    <div class="container page">
        <header class="page-head page-head--split">
            <div>
                <p class="eyebrow">Library</p>
                <h1 class="page-head__title">Browse notes</h1>
                <p class="page-head__lead">Find lecture notes, reviewers and study guides shared by fellow students.</p>
            </div>

            <x-button :href="route('notes.create')" icon-end="arrow-right">Upload a Note</x-button>
        </header>

        <form class="filters" method="GET" action="{{ route('notes.index') }}" role="search" aria-label="Filter notes">
            <x-field label="Search" for="search" class="filters__search">
                <input
                    class="field__input field__input--icon"
                    type="search"
                    id="search"
                    name="search"
                    value="{{ $filters['search'] }}"
                    placeholder="Note title or course code, e.g. CS 2100"
                    autocomplete="off"
                    maxlength="100"
                >
                <x-icon name="search" class="field__leading-icon" />
            </x-field>

            <x-field label="Subject" for="subject">
                <select class="field__select" id="subject" name="subject">
                    <option value="">All subjects</option>
                    @foreach ($subjects as $subject)
                        <option value="{{ $subject->slug }}" @selected($filters['subject'] === $subject->slug)>{{ $subject->name }}</option>
                    @endforeach
                </select>
                <x-icon name="chevron-down" class="field__select-icon" />
            </x-field>

            <x-field label="Sort by" for="sort">
                <select class="field__select" id="sort" name="sort">
                    @foreach ($sortOptions as $value => $label)
                        <option value="{{ $value }}" @selected($filters['sort'] === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <x-icon name="chevron-down" class="field__select-icon" />
            </x-field>

            <div class="filters__actions">
                <x-button type="submit">Apply</x-button>
                @if ($isFiltered)
                    <x-button :href="route('notes.index', ['sort' => $filters['sort']])" variant="ghost">Clear</x-button>
                @endif
            </div>
        </form>

        @if ($preferredSubjects->isNotEmpty())
            <nav class="quick-filters" aria-label="Your subjects">
                <span class="quick-filters__label">Your subjects:</span>
                @foreach ($preferredSubjects as $subject)
                    <a
                        href="{{ route('notes.index', ['subject' => $subject->slug, 'sort' => $filters['sort']]) }}"
                        class="chip-link"
                        @if ($filters['subject'] === $subject->slug) aria-current="true" @endif
                    >{{ $subject->name }}</a>
                @endforeach
                <a href="{{ route('settings') }}#preferences" class="quick-filters__edit">Edit</a>
            </nav>
        @endif

        @if ($resources->isNotEmpty())
            <p class="page__count" role="status">
                Showing {{ $resources->firstItem() }}–{{ $resources->lastItem() }} of {{ $resources->total() }}
                {{ \Illuminate\Support\Str::plural('note', $resources->total()) }}{{ $isFiltered ? ' that match your filters' : '' }},
                sorted by {{ \Illuminate\Support\Str::lower($sortOptions[$filters['sort']]) }}.
            </p>

            <div class="notes-grid">
                @foreach ($resources as $resource)
                    <x-note-card :resource="$resource" :preferred="in_array($resource->course->subject->slug, $preferredSlugs, true)" />
                @endforeach
            </div>

            <x-pager :paginator="$resources" label="Library pages" />
        @elseif ($hasAnyResources)
            <div class="empty-state">
                <span class="icon-tile icon-tile--violet"><x-icon name="search" /></span>
                <h2 class="empty-state__title">No notes match your search</h2>
                <p class="empty-state__text">Try a different title or course code, or pick another subject.</p>
                <x-button :href="route('notes.index')" variant="secondary">Clear filters</x-button>
            </div>
        @else
            <div class="empty-state">
                <span class="icon-tile icon-tile--blue"><x-icon name="file-text" /></span>
                <h2 class="empty-state__title">No notes have been shared yet</h2>
                <p class="empty-state__text">Be the first to share lecture notes, a reviewer or a study guide with your classmates.</p>
                <x-button :href="route('notes.create')" icon-end="arrow-right">Upload a Note</x-button>
            </div>
        @endif
    </div>
@endsection
