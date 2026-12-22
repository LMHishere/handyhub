@props(['avg' => null, 'count' => 0])

@if ($count)
    <span {{ $attributes->merge(['class' => 'rating-line']) }}>
        <x-stars :rating="$avg" /> <b>{{ number_format((float) $avg, 1) }}</b> <span class="muted">({{ $count }})</span>
    </span>
@else
    <span {{ $attributes->merge(['class' => 'rating-line muted']) }}>No reviews yet</span>
@endif
