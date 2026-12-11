@php
    $primaryLinks = auth()->check()
        ? array_filter([
            ['route' => 'notes.index', 'label' => 'Browse Notes', 'active' => ['notes.index', 'notes.show']],
            ['route' => 'notes.create', 'label' => 'Upload', 'active' => ['notes.create']],
            ['route' => 'notes.mine', 'label' => 'My Uploads', 'active' => ['notes.mine', 'notes.edit']],
            ['route' => 'bookmarks.index', 'label' => 'Saved', 'active' => ['bookmarks.index']],
            auth()->user()->can('access-admin') ? ['route' => 'admin.dashboard', 'label' => 'Admin', 'active' => ['admin.*']] : null,
        ])
        : [];
@endphp

<header class="navbar" data-navbar>
    <div class="container navbar__inner">
        <x-brand />

        <nav class="navbar__links" aria-label="Primary">
            @auth
                @foreach ($primaryLinks as $link)
                    <a href="{{ route($link['route']) }}" class="navbar__link" @if (request()->routeIs(...$link['active'])) aria-current="page" @endif>{{ $link['label'] }}</a>
                @endforeach
            @else
                <a href="{{ route('home') }}#explore" class="navbar__link">Explore Notes</a>
                <a href="{{ route('home') }}#how-it-works" class="navbar__link">How It Works</a>
            @endauth
        </nav>

        <div class="navbar__actions">
            @auth
                <a href="{{ route('settings') }}" class="navbar__user" title="Settings for {{ auth()->user()->email }}" @if (request()->routeIs('settings')) aria-current="page" @endif>
                    <span class="avatar" aria-hidden="true">{{ auth()->user()->initials() }}</span>
                    <span class="navbar__user-name">{{ auth()->user()->name }}</span>
                    <span class="visually-hidden">— Settings</span>
                </a>

                <form method="POST" action="{{ route('logout') }}" class="navbar__logout">
                    @csrf
                    <x-button type="submit" variant="secondary" size="sm">Log Out</x-button>
                </form>
            @else
                <x-button :href="route('register')" variant="ghost" size="sm" class="navbar__register">Sign Up</x-button>
                <x-button :href="route('login')" variant="secondary" size="sm" icon="log-in">Log In</x-button>
            @endauth

            <button
                type="button"
                class="navbar__toggle"
                data-nav-toggle
                aria-controls="nav-panel"
                aria-expanded="false"
                aria-label="Open menu"
            >
                <x-icon name="menu" data-icon-open />
                <x-icon name="close" data-icon-close hidden />
            </button>
        </div>
    </div>

    <div class="navbar__panel" id="nav-panel" data-nav-panel>
        <nav class="container navbar__panel-links" aria-label="Primary (mobile)">
            @auth
                @foreach ($primaryLinks as $link)
                    <a href="{{ route($link['route']) }}" @if (request()->routeIs(...$link['active'])) aria-current="page" @endif>
                        {{ $link['label'] }}
                        <x-icon name="arrow-right" />
                    </a>
                @endforeach
                <a href="{{ route('settings') }}" @if (request()->routeIs('settings')) aria-current="page" @endif>
                    Settings
                    <x-icon name="arrow-right" />
                </a>
            @else
                <a href="{{ route('home') }}#explore">
                    Explore Notes
                    <x-icon name="arrow-right" />
                </a>
                <a href="{{ route('home') }}#how-it-works">
                    How It Works
                    <x-icon name="arrow-right" />
                </a>
                <a href="{{ route('register') }}">
                    Create an Account
                    <x-icon name="arrow-right" />
                </a>
            @endauth
        </nav>
    </div>
</header>
