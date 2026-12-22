{{-- One popup per page showing a booking's location on Google Maps, filled from the clicked button's data. --}}
<dialog class="modal" id="map-dialog" style="width:min(720px, 100%)">
    <div class="modal-head">
        <h3>📍 Service location</h3>
        <button type="button" class="modal-close" aria-label="Close" onclick="this.closest('dialog').close()">×</button>
    </div>
    <div class="modal-body">
        <p style="margin-top:0">
            <b id="map-location"></b> <span class="badge badge-brand" id="map-exact" hidden>Exact location</span><br>
            <span class="muted small" id="map-info"></span>
        </p>
        <iframe class="map-embed" id="map-frame" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="Map"></iframe>
    </div>
    <div class="modal-foot">
        <a class="btn btn-outline" id="map-open" target="_blank" rel="noopener">Open in Google Maps</a>
        <a class="btn btn-primary" id="map-directions" target="_blank" rel="noopener">Get directions</a>
    </div>
</dialog>
<script>
    (() => {
        const dialog = document.getElementById('map-dialog');
        const q = (id) => document.getElementById(id);
        dialog.addEventListener('click', (e) => { if (e.target === dialog) { dialog.close(); } });
        document.querySelectorAll('[data-map]').forEach((button) => button.addEventListener('click', () => {
            const query = encodeURIComponent(button.dataset.query);
            q('map-location').textContent = button.dataset.location;
            q('map-exact').hidden = !button.dataset.exact;
            q('map-info').textContent = button.dataset.info;
            q('map-frame').title = 'Map of ' + button.dataset.location;
            q('map-frame').src = 'https://www.google.com/maps?q=' + query + '&output=embed';
            q('map-open').href = 'https://www.google.com/maps/search/?api=1&query=' + query;
            q('map-directions').href = 'https://www.google.com/maps/dir/?api=1&destination=' + query;
            dialog.showModal();
        }));
    })();
</script>
