<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#0b0b0d">
<meta name="description" content="@yield('description', 'CampusNotes is where students discover and share lecture notes, reviewers and study guides with classmates, organised by course.')">

<title>@yield('title', 'CampusNotes')</title>

<link rel="icon" href="{{ asset('images/logo-mark.svg') }}" type="image/svg+xml">
<link rel="preload" href="{{ asset('fonts/InterVariable.woff2') }}" as="font" type="font/woff2" crossorigin>
{{-- Runs before the stylesheet so a saved light theme is applied without a dark flash. --}}
<script src="{{ asset('js/theme.js') }}"></script>
<link rel="stylesheet" href="{{ asset('css/app.css') }}">
<script src="{{ asset('js/app.js') }}" defer></script>
@stack('scripts')
