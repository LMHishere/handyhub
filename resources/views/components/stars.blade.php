@props(['rating' => 0])

@php
    $filled = max(0, min(5, (int) round((float) $rating)));
@endphp
<span {{ $attributes->merge(['class' => 'stars']) }} aria-label="{{ number_format((float) $rating, 1) }} out of 5">{{ str_repeat('★', $filled) }}<span class="off">{{ str_repeat('★', 5 - $filled) }}</span></span>
