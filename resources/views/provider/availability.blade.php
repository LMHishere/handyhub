@use('App\Http\Requests\Provider\AvailabilityRequest')

@php
    $dayNames = [1 => 'Mon', 2 => 'Tue', 3 => 'Wed', 4 => 'Thu', 5 => 'Fri', 6 => 'Sat', 0 => 'Sun'];
    $chosenDays = array_map('intval', old('days', $availability['days']));
    $slotLabels = [30 => '30 minutes', 60 => '1 hour', 90 => '1.5 hours', 120 => '2 hours'];
@endphp

<x-provider.shell title="Availability" active="availability">
    <div class="dash-title"><h2>Availability</h2></div>

    <div class="grid grid-2">
        <form class="card" method="POST" action="{{ route('provider.availability.update') }}">
            @csrf
            @method('PUT')
            <h3>Weekly hours</h3>
            <div class="form-group">
                <label>Working days</label>
                <div class="day-picker">
                    @foreach ($dayNames as $day => $name)
                        <label><input type="checkbox" name="days[]" value="{{ $day }}" @checked(in_array($day, $chosenDays, true))><span>{{ $name }}</span></label>
                    @endforeach
                </div>
                @error('days.*')
                    <div class="error-text" role="alert">{{ $message }}</div>
                @enderror
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="av-start">Start time</label>
                    <input type="time" id="av-start" name="start" required value="{{ old('start', $availability['start']) }}">
                    @error('start')
                        <div class="error-text" role="alert">{{ $message }}</div>
                    @enderror
                </div>
                <div class="form-group">
                    <label for="av-end">End time</label>
                    <input type="time" id="av-end" name="end" required value="{{ old('end', $availability['end']) }}">
                    @error('end')
                        <div class="error-text" role="alert">{{ $message }}</div>
                    @enderror
                </div>
            </div>
            <div class="form-group">
                <label for="av-slot">Booking slot every</label>
                <select id="av-slot" name="slot_minutes">
                    @foreach (AvailabilityRequest::SLOT_MINUTES as $minutes)
                        <option value="{{ $minutes }}" @selected((int) old('slot_minutes', $availability['slotMinutes']) === $minutes)>{{ $slotLabels[$minutes] ?? $minutes.' minutes' }}</option>
                    @endforeach
                </select>
            </div>
            <button class="btn btn-primary" type="submit">Save hours</button>
        </form>

        <div class="card">
            <h3>Days off</h3>
            <p class="muted small">Block specific dates (holidays, personal days). Customers can't book these.</p>
            <form class="row" method="POST" action="{{ route('provider.availability.block') }}">
                @csrf
                <input type="date" name="date" style="flex:1;width:auto" required min="{{ now()->toDateString() }}" aria-label="Date to block">
                <button class="btn btn-outline" type="submit">Block date</button>
            </form>
            @error('date')
                <div class="error-text" role="alert">{{ $message }}</div>
            @enderror
            <div class="stack" style="margin-top:14px">
                @forelse ($blockedDates as $date)
                    <div class="row between">
                        <span>🚫 {{ \Illuminate\Support\Carbon::parse($date)->format('D, M j, Y') }}</span>
                        <form method="POST" action="{{ route('provider.availability.unblock', $date) }}">
                            @csrf
                            @method('DELETE')
                            <button class="btn btn-ghost btn-sm" type="submit">Remove</button>
                        </form>
                    </div>
                @empty
                    <p class="muted small">No days off scheduled.</p>
                @endforelse
            </div>
        </div>
    </div>

    <div class="card" style="margin-top:18px">
        <h3>Preview: next 7 days</h3>
        <div class="small">
            @foreach ($preview as $day)
                <div class="service-row" style="padding:8px 0">
                    <b style="width:150px">{{ $day['date']->format('D, M j, Y') }}</b>
                    <span class="muted">{{ $day['total'] ? "{$day['free']} of {$day['total']} slots free" : 'Closed' }}</span>
                </div>
            @endforeach
        </div>
    </div>
</x-provider.shell>
