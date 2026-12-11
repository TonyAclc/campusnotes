@props(['number', 'title', 'icon', 'tone' => 'blue'])

<li {{ $attributes->merge(['class' => 'step']) }}>
    <div class="step__head">
        <span class="icon-tile icon-tile--{{ $tone }}">
            <x-icon :name="$icon" />
        </span>
        <span class="step__num" aria-hidden="true">{{ $number }}</span>
    </div>

    <h3 class="step__title">{{ $title }}</h3>
    <p class="step__text">{{ $slot }}</p>
</li>
