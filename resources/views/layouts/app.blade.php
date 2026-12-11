<!DOCTYPE html>
<html lang="en" data-theme="{{ auth()->user()?->preferredTheme() ?? 'dark' }}" @auth data-theme-account @endauth>
<head>
    @include('partials.head')
</head>
<body>
    <a href="#main" class="skip-link">Skip to main content</a>

    <div class="site">
        @include('partials.navbar')

        <main id="main" class="site__main">
            @include('partials.flash')
            @yield('content')
        </main>

        @include('partials.footer')
    </div>
</body>
</html>
