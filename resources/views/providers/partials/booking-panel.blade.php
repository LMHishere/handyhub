{{-- Booking form on the provider profile. Free times come from providers.slots; the server checks everything again on submit. --}}
@php
    $viewer = auth()->user();
    $chosenId = (int) old('service_id', $selectedServiceId);
    $chosen = $bookableServices->firstWhere('id', $chosenId) ?? $bookableServices->first();
@endphp

<aside class="card booking-panel" id="booking-panel">
    <h3>Book a service</h3>

    @if (! $provider->isPublicProvider())
        <p class="muted">Booking opens once this profile is public.</p>
    @elseif ($bookableServices->isEmpty())
        <p class="muted">No bookable services right now.</p>
    @else
        <form method="POST" action="{{ route('bookings.store') }}" id="booking-form"
            data-slots-url="{{ route('providers.slots', $provider) }}" data-old-time="{{ old('time') }}">
            @csrf

            @error('service_id')
                <div class="alert alert-warn" role="alert">{{ $message }}</div>
            @enderror

            <div class="form-group" style="margin-top:12px">
                <label for="b-service">Service</label>
                <select id="b-service" name="service_id">
                    @foreach ($bookableServices as $service)
                        <option value="{{ $service->id }}" @selected($service->id === $chosen->id)
                            data-price="{{ (float) $service->price }}" data-duration="{{ $service->duration_label }}">
                            {{ $service->title }} — <x-money :amount="$service->price" />
                        </option>
                    @endforeach
                </select>
                <div class="hint" id="b-duration">⏱ {{ $chosen->duration_label }}</div>
            </div>

            <div class="form-group">
                <label for="b-date">Date</label>
                <input type="date" id="b-date" name="date" value="{{ old('date') }}"
                    min="{{ now()->toDateString() }}"
                    max="{{ now()->addDays(\App\Http\Requests\StoreBookingRequest::MAX_DAYS_AHEAD)->toDateString() }}">
                @error('date')
                    <div class="error-text" role="alert">{{ $message }}</div>
                @enderror
            </div>

            <div class="form-group">
                <label>Time</label>
                <div id="slot-list"><p class="muted small">Choose a date to see available times.</p></div>
                <input type="hidden" name="time" id="b-time" value="{{ old('time') }}">
                @error('time')
                    <div class="error-text" role="alert">{{ $message }}</div>
                @enderror
            </div>

            <div class="form-group">
                <label for="b-phone">Phone number *</label>
                <input type="tel" id="b-phone" name="phone" required maxlength="20" placeholder="e.g. 012 345 678"
                    value="{{ old('phone', $viewer?->phone) }}">
                @error('phone')
                    <div class="error-text" role="alert">{{ $message }}</div>
                @enderror
            </div>

            <div class="form-group">
                <label for="b-location">Service location *</label>
                <input type="text" id="b-location" name="location" maxlength="200" placeholder="Street, area, city"
                    value="{{ old('location', $viewer?->location) }}">
                <input type="hidden" name="lat" id="b-lat" value="{{ old('lat') }}">
                <input type="hidden" name="lng" id="b-lng" value="{{ old('lng') }}">
                <div class="loc-tools" id="loc-tools" hidden></div>
                <div class="hint" id="loc-msg" role="status"></div>
                @error('location')
                    <div class="error-text" role="alert">{{ $message }}</div>
                @enderror
                @error('lat')
                    <div class="error-text" role="alert">{{ $message }}</div>
                @enderror
            </div>

            <div class="form-group">
                <label for="b-notes">Notes for the provider (optional)</label>
                <textarea id="b-notes" name="notes" maxlength="500" placeholder="Access info, what needs doing…">{{ old('notes') }}</textarea>
                @error('notes')
                    <div class="error-text" role="alert">{{ $message }}</div>
                @enderror
            </div>

            @guest
                <a class="btn btn-primary btn-block" href="{{ route('login') }}">Log in to book</a>
            @else
                @if ($viewer->isCustomer())
                    <button class="btn btn-primary btn-block" type="submit" id="book-btn">
                        Request booking · <x-money :amount="$chosen->price" />
                    </button>
                @else
                    <p class="muted small" style="margin:0">Only customer accounts can make bookings.</p>
                @endif
            @endguest
            <p class="hint" style="text-align:center">You won't be charged now. The provider confirms your request.</p>
        </form>

        <script>
            (() => {
                const form = document.getElementById('booking-form');
                const serviceEl = form.querySelector('#b-service');
                const dateEl = form.querySelector('#b-date');
                const timeEl = form.querySelector('#b-time');
                const list = form.querySelector('#slot-list');
                const durationEl = form.querySelector('#b-duration');
                const submit = form.querySelector('#book-btn');
                const latEl = form.querySelector('#b-lat');
                const lngEl = form.querySelector('#b-lng');
                const tools = form.querySelector('#loc-tools');
                const locMsg = form.querySelector('#loc-msg');
                let wantedTime = form.dataset.oldTime || '';
                let accuracy = null;
                let locating = false;
                let request = 0;

                const money = (value) => '$' + (value % 1 === 0
                    ? value.toLocaleString('en-US')
                    : value.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
                const note = (text) => { const p = document.createElement('p'); p.className = 'muted small'; p.textContent = text; list.replaceChildren(p); };

                function setTime(time) {
                    timeEl.value = time;
                    list.querySelectorAll('.slot').forEach((b) => b.classList.toggle('selected', b.dataset.time === time));
                    if (submit) submit.disabled = !time;
                }

                function syncService() {
                    const option = serviceEl.selectedOptions[0];
                    durationEl.textContent = '⏱ ' + option.dataset.duration;
                    if (submit) submit.textContent = 'Request booking · ' + money(Number(option.dataset.price));
                }

                async function loadSlots() {
                    const keep = wantedTime || timeEl.value;
                    wantedTime = '';
                    setTime('');
                    if (!dateEl.value) { note('Choose a date to see available times.'); return; }

                    const id = ++request;
                    note('Loading times…');
                    try {
                        const url = new URL(form.dataset.slotsUrl);
                        url.searchParams.set('service', serviceEl.value);
                        url.searchParams.set('date', dateEl.value);
                        const response = await fetch(url, { headers: { Accept: 'application/json' } });
                        if (!response.ok) { throw new Error(response.statusText); }
                        const { slots } = await response.json();
                        if (id !== request) { return; }
                        if (!slots.length) { note('Not available on this day. Please pick another date.'); return; }

                        const grid = document.createElement('div');
                        grid.className = 'slots';
                        slots.forEach((slot) => {
                            const b = document.createElement('button');
                            b.type = 'button';
                            b.className = 'slot';
                            b.dataset.time = slot.time;
                            b.textContent = slot.label;
                            b.disabled = !slot.available;
                            b.onclick = () => setTime(slot.time);
                            grid.append(b);
                        });
                        list.replaceChildren(grid);
                        if (slots.some((s) => s.time === keep && s.available)) { setTime(keep); }
                    } catch (e) {
                        if (id === request) { note("Couldn't load times. Please try again."); }
                    }
                }

                function renderLocation() {
                    tools.replaceChildren();
                    if (latEl.value && lngEl.value) {
                        const ok = document.createElement('span');
                        ok.className = 'loc-ok';
                        ok.textContent = '✓ Location pinned' + (accuracy ? ` (±${Math.max(1, Math.round(accuracy))} m)` : '');
                        const map = document.createElement('a');
                        map.className = 'small';
                        map.target = '_blank';
                        map.rel = 'noopener';
                        map.href = 'https://www.google.com/maps/search/?api=1&query=' + encodeURIComponent(latEl.value + ',' + lngEl.value);
                        map.textContent = 'Check on map';
                        const remove = document.createElement('button');
                        remove.type = 'button';
                        remove.className = 'btn btn-ghost btn-sm';
                        remove.textContent = 'Remove';
                        remove.onclick = () => { latEl.value = ''; lngEl.value = ''; accuracy = null; locMsg.textContent = ''; renderLocation(); };
                        tools.append(ok, map, remove);
                    } else {
                        const locate = document.createElement('button');
                        locate.type = 'button';
                        locate.className = 'btn btn-outline btn-sm';
                        locate.disabled = locating;
                        locate.textContent = locating ? 'Finding your location…' : '📍 Use my current location';
                        locate.onclick = useCurrentLocation;
                        tools.append(locate);
                    }
                }

                function useCurrentLocation() {
                    if (!window.isSecureContext) {
                        locMsg.textContent = 'Location only works on https:// or localhost. Please type the address.';
                        return;
                    }
                    locating = true;
                    renderLocation();
                    navigator.geolocation.getCurrentPosition(
                        (pos) => {
                            locating = false;
                            latEl.value = pos.coords.latitude.toFixed(6);
                            lngEl.value = pos.coords.longitude.toFixed(6);
                            accuracy = pos.coords.accuracy;
                            locMsg.textContent = accuracy > 500
                                ? 'Location pinned, but only roughly. Please add details in the box.'
                                : 'Location pinned. Add house no. or landmark in the box if needed.';
                            renderLocation();
                        },
                        (err) => {
                            locating = false;
                            locMsg.textContent = err.code === 1
                                ? 'Location access was blocked. Allow it from the icon in the address bar, or type the address.'
                                : "Couldn't get your location. Please type the address.";
                            renderLocation();
                        },
                        { enableHighAccuracy: true, timeout: 15000, maximumAge: 60000 }
                    );
                }

                serviceEl.addEventListener('change', () => { syncService(); loadSlots(); });
                dateEl.addEventListener('change', loadSlots);
                document.querySelectorAll('[data-pick]').forEach((link) => link.addEventListener('click', (e) => {
                    e.preventDefault();
                    serviceEl.value = link.dataset.pick;
                    serviceEl.dispatchEvent(new Event('change'));
                    document.getElementById('booking-panel').scrollIntoView({ behavior: 'smooth', block: 'start' });
                }));

                if ('geolocation' in navigator) { tools.hidden = false; renderLocation(); }
                syncService();
                loadSlots();
            })();
        </script>
    @endif
</aside>
