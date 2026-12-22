{{-- Approve / Decline for a provider waiting, or Revoke approval for an approved one. --}}
@php
    $actions = $provider->approved
        ? ['revoke' => ['Revoke approval', 'btn-outline', 'Revoke approval? The provider will be hidden from customers.']]
        : array_filter([
            'approve' => ['Approve', 'btn-ok', null],
            'decline' => $provider->declined ? null : ['Decline', 'btn-outline', "Decline {$provider->display_name}? They stay hidden from customers and will see that their request was declined. You can still approve them later."],
        ]);
@endphp

@foreach ($actions as $action => [$label, $style, $confirm])
    <form method="POST" action="{{ route('admin.providers.approval', $provider) }}" @if ($confirm) onsubmit="return confirm(@js($confirm))" @endif>
        @csrf
        @method('PATCH')
        <input type="hidden" name="action" value="{{ $action }}">
        <button class="btn {{ $style }} btn-sm" type="submit">{{ $label }}</button>
    </form>
@endforeach
