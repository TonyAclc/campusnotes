@props(['id', 'title', 'description', 'icon'])

<section {{ $attributes->merge(['class' => 'settings-section']) }} id="{{ $id }}" aria-labelledby="{{ $id }}-title">
    <header class="settings-section__head">
        <h2 class="settings-section__title" id="{{ $id }}-title">
            <x-icon :name="$icon" />
            {{ $title }}
        </h2>
        <p class="settings-section__desc">{{ $description }}</p>
    </header>

    <div class="settings-section__body">
        {{ $slot }}
    </div>
</section>
