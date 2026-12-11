@php
    $adminLinks = [
        ['route' => 'admin.dashboard', 'label' => 'Overview', 'icon' => 'shield'],
        ['route' => 'admin.reports.index', 'label' => 'Reports', 'icon' => 'flag'],
        ['route' => 'admin.resources.index', 'label' => 'Notes', 'icon' => 'file-text'],
        ['route' => 'admin.comments.index', 'label' => 'Comments', 'icon' => 'message'],
        ['route' => 'admin.catalog.index', 'label' => 'Subjects & Courses', 'icon' => 'layers'],
        ['route' => 'admin.users.index', 'label' => 'Users', 'icon' => 'users'],
    ];
@endphp

<header class="page-head admin-head">
    <p class="eyebrow">Administration</p>
    <h1 class="page-head__title">{{ $title }}</h1>
    @isset($lead)
        <p class="page-head__lead">{{ $lead }}</p>
    @endisset
</header>

<nav class="tabs" aria-label="Administration sections">
    @foreach ($adminLinks as $link)
        <a href="{{ route($link['route']) }}" class="tabs__link" @if (request()->routeIs($link['route'])) aria-current="page" @endif>
            <x-icon :name="$link['icon']" />
            {{ $link['label'] }}
        </a>
    @endforeach
</nav>
