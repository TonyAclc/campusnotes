@extends('layouts.app')

@section('title', 'Reports — CampusNotes Admin')

@section('content')
    <div class="container page">
        @include('admin._nav', ['title' => 'Reports', 'lead' => 'Review what students reported, then resolve or dismiss each report.'])

        <nav class="segmented" aria-label="Filter reports by status">
            @foreach ($statuses as $value => $label)
                <a href="{{ route('admin.reports.index', ['status' => $value]) }}" class="segmented__link" @if ($status === $value) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </nav>

        @if ($errors->any())
            <x-notice tone="error" class="page__notice" role="alert">{{ $errors->first() }}</x-notice>
        @endif

        @forelse ($reports as $report)
            <article class="panel report-card" aria-labelledby="report-{{ $report->id }}-title">
                <div class="report-card__head">
                    <div>
                        <p class="report-card__reason">
                            <x-icon name="flag" />
                            {{ $report->reasonLabel() }}
                            <x-status-badge :status="$report->status" :label="$report->statusLabel()" />
                        </p>
                        <h2 class="report-card__title" id="report-{{ $report->id }}-title">
                            Report #{{ $report->id }} on
                            <a href="{{ route('notes.show', $report->resource) }}">{{ $report->resource->title }}</a>
                        </h2>
                        <p class="list-row__meta">
                            {{ $report->resource->course->code }} &middot; uploaded by {{ $report->resource->user->name }} &middot;
                            note is <strong>{{ strtolower($report->resource->statusLabel()) }}</strong>
                        </p>
                    </div>
                    <p class="list-row__meta report-card__by">
                        Reported by {{ $report->user->name }}<br>
                        <time datetime="{{ $report->created_at->toIso8601String() }}">{{ $report->created_at->format('M j, Y g:i A') }}</time>
                    </p>
                </div>

                @if ($report->details)
                    <blockquote class="report-card__details">{!! nl2br(e($report->details)) !!}</blockquote>
                @else
                    <p class="list-row__meta">No explanation given.</p>
                @endif

                @if ($report->isOpen())
                    <form method="POST" action="{{ route('admin.reports.update', $report) }}" class="report-card__form">
                        @csrf
                        @method('PATCH')

                        <div class="report-card__fields">
                            <x-field label="Set the note's status" for="resource-status-{{ $report->id }}">
                                <select class="field__select" id="resource-status-{{ $report->id }}" name="resource_status">
                                    <option value="">Leave as {{ strtolower($report->resource->statusLabel()) }}</option>
                                    @foreach ($resourceStatuses as $value => $label)
                                        @continue($value === $report->resource->status)
                                        <option value="{{ $value }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                                <x-icon name="chevron-down" class="field__select-icon" />
                            </x-field>

                            <x-field label="Note for the record (optional)" for="resolution-note-{{ $report->id }}" hint="Shown to the uploader if you change the note's status.">
                                <input class="field__input" type="text" id="resolution-note-{{ $report->id }}" name="resolution_note" maxlength="1000" aria-describedby="resolution-note-{{ $report->id }}-hint">
                            </x-field>
                        </div>

                        <div class="report-card__actions">
                            <x-button type="submit" name="action" value="resolve" icon="check">Resolve</x-button>
                            <x-button type="submit" name="action" value="dismiss" variant="secondary">Dismiss</x-button>
                        </div>
                    </form>
                @else
                    <p class="list-row__meta">
                        {{ $report->statusLabel() }} by {{ $report->reviewer?->name ?? 'a former administrator' }}
                        @if ($report->reviewed_at)
                            on <time datetime="{{ $report->reviewed_at->toIso8601String() }}">{{ $report->reviewed_at->format('M j, Y g:i A') }}</time>
                        @endif
                        @if ($report->resolution_note)
                            &middot; “{{ $report->resolution_note }}”
                        @endif
                    </p>
                    <form method="POST" action="{{ route('admin.reports.update', $report) }}">
                        @csrf
                        @method('PATCH')
                        <button type="submit" name="action" value="reopen" class="link-button">Reopen report</button>
                    </form>
                @endif
            </article>
        @empty
            <div class="empty-state">
                <span class="icon-tile icon-tile--blue"><x-icon name="flag" /></span>
                <h2 class="empty-state__title">No {{ strtolower($statuses[$status]) }} reports</h2>
                <p class="empty-state__text">When students report a note, it shows up under Open.</p>
            </div>
        @endforelse

        <x-pager :paginator="$reports" label="Report pages" />
    </div>
@endsection
