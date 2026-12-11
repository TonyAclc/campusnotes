@extends('layouts.app')

@section('title', 'Notes — CampusNotes Admin')

@section('content')
    <div class="container page">
        @include('admin._nav', ['title' => 'Notes', 'lead' => 'Every uploaded note, whatever its status. Change a status to hide or restore a note.'])

        <form class="filters filters--compact" method="GET" action="{{ route('admin.resources.index') }}" role="search" aria-label="Filter notes">
            <x-field label="Search" for="search" class="filters__search">
                <input class="field__input field__input--icon" type="search" id="search" name="search" value="{{ $search }}" placeholder="Title or course code" autocomplete="off">
                <x-icon name="search" class="field__leading-icon" />
            </x-field>

            <x-field label="Status" for="status">
                <select class="field__select" id="status" name="status">
                    <option value="">All statuses</option>
                    @foreach ($statuses as $value => $label)
                        <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <x-icon name="chevron-down" class="field__select-icon" />
            </x-field>

            <div class="filters__actions">
                <x-button type="submit">Apply</x-button>
                @if ($status !== '' || $search !== '')
                    <x-button :href="route('admin.resources.index')" variant="ghost">Clear</x-button>
                @endif
            </div>
        </form>

        @if ($errors->any())
            <x-notice tone="error" class="page__notice" role="alert">{{ $errors->first() }}</x-notice>
        @endif

        @if ($resources->isEmpty())
            <div class="empty-state">
                <span class="icon-tile icon-tile--blue"><x-icon name="file-text" /></span>
                <h2 class="empty-state__title">No notes found</h2>
                <p class="empty-state__text">Try a different search or status.</p>
            </div>
        @else
            <div class="table-wrap">
                <table class="data-table">
                    <caption class="visually-hidden">Uploaded notes</caption>
                    <thead>
                        <tr>
                            <th scope="col">Note</th>
                            <th scope="col">Uploader</th>
                            <th scope="col">Status</th>
                            <th scope="col">Change status</th>
                            <th scope="col"><span class="visually-hidden">Delete</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($resources as $resource)
                            <tr>
                                <td data-label="Note">
                                    <a href="{{ route('notes.show', $resource) }}" class="data-table__strong">{{ $resource->title }}</a>
                                    <span class="data-table__sub">{{ $resource->course->code }} &middot; {{ $resource->created_at->format('M j, Y') }}</span>
                                    @if ($resource->open_reports_count > 0)
                                        <a href="{{ route('admin.reports.index') }}" class="data-table__alert">{{ $resource->open_reports_count }} open {{ \Illuminate\Support\Str::plural('report', $resource->open_reports_count) }}</a>
                                    @endif
                                </td>
                                <td data-label="Uploader">{{ $resource->user->name }}</td>
                                <td data-label="Status">
                                    <x-status-badge :status="$resource->status" :label="$resource->statusLabel()" />
                                    @if ($resource->moderation_note)
                                        <span class="data-table__sub">“{{ $resource->moderation_note }}”</span>
                                    @endif
                                </td>
                                <td data-label="Change status">
                                    <form method="POST" action="{{ route('admin.resources.update', $resource) }}" class="inline-form">
                                        @csrf
                                        @method('PATCH')
                                        <label class="visually-hidden" for="status-{{ $resource->id }}">New status for {{ $resource->title }}</label>
                                        <select class="field__select field__select--sm" id="status-{{ $resource->id }}" name="status">
                                            @foreach ($statuses as $value => $label)
                                                <option value="{{ $value }}" @selected($resource->status === $value)>{{ $label }}</option>
                                            @endforeach
                                        </select>
                                        <label class="visually-hidden" for="moderation-note-{{ $resource->id }}">Note for the uploader</label>
                                        <input class="field__input field__input--sm" type="text" id="moderation-note-{{ $resource->id }}" name="moderation_note" maxlength="1000" placeholder="Note for uploader (optional)" value="{{ $resource->moderation_note }}">
                                        <x-button type="submit" variant="secondary" size="sm">Update</x-button>
                                    </form>
                                </td>
                                <td data-label="Delete">
                                    <form method="POST" action="{{ route('admin.resources.destroy', $resource) }}" data-confirm="Permanently delete &quot;{{ $resource->title }}&quot; and its file? This cannot be undone.">
                                        @csrf
                                        @method('DELETE')
                                        <x-button type="submit" variant="danger" size="sm" icon="trash">Delete<span class="visually-hidden"> {{ $resource->title }}</span></x-button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <x-pager :paginator="$resources" label="Note pages" />
        @endif
    </div>
@endsection
