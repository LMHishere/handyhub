@props(['user' => null, 'size' => null])

@php($classes = 'avatar'.($size ? ' avatar-'.$size : ''))
@if (! $user)
    <span {{ $attributes->merge(['class' => $classes]) }} style="background:#9aa5a1">?</span>
@elseif ($user->avatar)
    <img {{ $attributes->merge(['class' => $classes]) }} src="{{ asset('storage/'.$user->avatar) }}" alt="">
@else
    <span {{ $attributes->merge(['class' => $classes]) }} style="background:{{ $user->avatar_color }}">{{ $user->initials }}</span>
@endif
