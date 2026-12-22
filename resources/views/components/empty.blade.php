@props(['icon' => '🔍'])

<div {{ $attributes->merge(['class' => 'empty']) }}>
    <div style="font-size:2rem">{{ $icon }}</div>
    <p style="margin:6px 0 0">{{ $slot }}</p>
</div>
