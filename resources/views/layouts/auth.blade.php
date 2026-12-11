<!DOCTYPE html>
<html lang="en" data-theme="{{ auth()->user()?->preferredTheme() ?? 'dark' }}" @auth data-theme-account @endauth>
<head>
    @include('partials.head')
</head>
<body>
    <a href="#main" class="skip-link">Skip to main content</a>

    <div class="site auth">
        <header class="container auth__top">
            <a href="{{ route('home') }}" class="auth__back">
                <x-icon name="arrow-left" />
                Back to Home
            </a>
        </header>

        <main id="main" class="auth__main">
            @yield('content')
        </main>

        <footer class="auth__foot">
            <p>&copy; {{ date('Y') }} CampusNotes</p>
        </footer>
    </div>
</body>
</html>
