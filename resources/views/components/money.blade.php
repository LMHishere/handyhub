{{-- $20 for whole amounts, $19.50 otherwise (as on the old site). --}}
@props(['amount' => 0])

@php($value = (float) $amount)
<span {{ $attributes }}>${{ fmod($value, 1.0) == 0.0 ? number_format($value) : number_format($value, 2) }}</span>
