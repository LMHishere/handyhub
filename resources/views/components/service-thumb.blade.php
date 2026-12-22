@props(['service'])

<div {{ $attributes->merge(['class' => 'thumb']) }}>
    @if ($service->image)
        <img src="{{ asset('storage/'.$service->image) }}" alt="">
    @else
        {{ $service->category?->icon ?? '🛠️' }}
    @endif
</div>
