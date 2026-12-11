@props(['href' => route('home')])

<a href="{{ $href }}" {{ $attributes->merge(['class' => 'brand']) }}>
    <img src="{{ asset('images/logo-mark.svg') }}" alt="" class="brand__mark" width="26" height="26">
    <span>CampusNotes</span>
</a>
