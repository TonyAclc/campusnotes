@extends('layouts.app')

@section('title', 'Admin Overview — CampusNotes')

@section('content')
    <div class="container page">
        @include('admin._nav', ['title' => 'Overview', 'lead' => 'What needs attention across CampusNotes right now.'])

        <div class="stat-grid">
            <a href="{{ route('admin.reports.index') }}" @class(['stat', 'stat--alert' => $stats['openReports'] > 0])>
                <span class="stat__value">{{ $stats['openReports'] }}</span>
                <span class="stat__label">Open {{ \Illuminate\Support\Str::plural('report', $stats['openReports']) }}</span>
            </a>
            <a href="{{ route('admin.resources.index', ['status' => 'under_review']) }}" class="stat">
                <span class="stat__value">{{ $stats['underReview'] }}</span>
                <span class="stat__label">Notes under review</span>
            </a>
            <a href="{{ route('admin.resources.index', ['status' => 'published']) }}" class="stat">
                <span class="stat__value">{{ $stats['published'] }}</span>
                <span class="stat__label">Published notes</span>
            </a>
            <a href="{{ route('admin.resources.index', ['status' => 'removed']) }}" class="stat">
                <span class="stat__value">{{ $stats['removed'] }}</span>
                <span class="stat__label">Removed notes</span>
            </a>
            <a href="{{ route('admin.users.index') }}" class="stat">
                <span class="stat__value">{{ $stats['students'] }}</span>
                <span class="stat__label">Students ({{ $stats['suspended'] }} suspended)</span>
            </a>
            <a href="{{ route('admin.comments.index') }}" class="stat">
                <span class="stat__value">{{ $stats['comments'] }}</span>
                <span class="stat__label">Comments ({{ $stats['hiddenComments'] }} hidden)</span>
            </a>
            <a href="{{ route('admin.catalog.index') }}" class="stat">
                <span class="stat__value">{{ $stats['courses'] }}</span>
                <span class="stat__label">Courses</span>
            </a>
        </div>

        <div class="admin-columns">
            <section class="panel" aria-labelledby="open-reports-title">
                <div class="panel__head">
                    <h2 class="panel__title" id="open-reports-title">Latest open reports</h2>
                    <a href="{{ route('admin.reports.index') }}" class="panel__link">All reports</a>
                </div>

                @forelse ($openReports as $report)
                    <article class="list-row">
                        <p class="list-row__title"><a href="{{ route('notes.show', $report->resource) }}">{{ $report->resource->title }}</a></p>
                        <p class="list-row__meta">
                            {{ $report->reasonLabel() }} &middot; by {{ $report->user->name }} &middot;
                            <time datetime="{{ $report->created_at->toIso8601String() }}">{{ $report->created_at->diffForHumans() }}</time>
                        </p>
                    </article>
                @empty
                    <p class="panel__empty">No open reports. Nice and quiet.</p>
                @endforelse
            </section>

            <section class="panel" aria-labelledby="recent-uploads-title">
                <div class="panel__head">
                    <h2 class="panel__title" id="recent-uploads-title">Recent uploads</h2>
                    <a href="{{ route('admin.resources.index') }}" class="panel__link">All notes</a>
                </div>

                @forelse ($recentUploads as $resource)
                    <article class="list-row">
                        <p class="list-row__title">
                            <a href="{{ route('notes.show', $resource) }}">{{ $resource->title }}</a>
                            <x-status-badge :status="$resource->status" :label="$resource->statusLabel()" />
                        </p>
                        <p class="list-row__meta">
                            {{ $resource->course->code }} &middot; {{ $resource->user->name }} &middot;
                            <time datetime="{{ $resource->created_at->toIso8601String() }}">{{ $resource->created_at->diffForHumans() }}</time>
                        </p>
                    </article>
                @empty
                    <p class="panel__empty">No notes have been uploaded yet.</p>
                @endforelse
            </section>
        </div>

        <section class="panel" aria-labelledby="statuses-title">
            <h2 class="panel__title" id="statuses-title">Moderation statuses</h2>
            <dl class="definition-list">
                <div><dt><x-status-badge status="published" label="Published" /></dt><dd>Listed in browse and search. Every signed-in student can open, preview, download, save, rate, comment on and report it.</dd></div>
                <div><dt><x-status-badge status="under_review" label="Under review" /></dt><dd>Hidden from browse and search while you look into it. Only the uploader and administrators can open or download it; the uploader can still edit it.</dd></div>
                <div><dt><x-status-badge status="removed" label="Removed" /></dt><dd>Taken down. Hidden like "under review", and the uploader can no longer edit or replace it (they can still delete it).</dd></div>
            </dl>
        </section>
    </div>
@endsection
