@props(['average' => null, 'count' => 0])

{{-- e.g. "★ 4.3 (12 ratings)", or "No ratings yet". --}}
<span {{ $attributes->merge(['class' => 'rating-summary']) }}>
    <x-icon name="star-filled" />
    @if ($count > 0)
        <span>
            <b>{{ number_format($average, 1) }}</b>
            <span class="rating-summary__count">({{ $count }} {{ \Illuminate\Support\Str::plural('rating', $count) }})</span>
        </span>
    @else
        <span class="rating-summary__count">No ratings yet</span>
    @endif
</span>
