@props(['subject', 'title', 'format', 'tone' => 'blue'])

<article {{ $attributes->merge(['class' => 'resource-card']) }}>
    <span class="icon-tile icon-tile--{{ $tone }} resource-card__icon">
        <x-icon name="file-text" />
    </span>

    <div class="resource-card__body">
        <p class="resource-card__subject">{{ $subject }}</p>
        <h3 class="resource-card__title">{{ $title }}</h3>
    </div>

    <p class="resource-card__format">
        <span class="visually-hidden">Format:</span>
        {{ $format }}
    </p>
</article>
