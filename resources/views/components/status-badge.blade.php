@props(['status', 'label'])

<span {{ $attributes->class(['status', 'status--'.str_replace('_', '-', $status)]) }}>{{ $label }}</span>
