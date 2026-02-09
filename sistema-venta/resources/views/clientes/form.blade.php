@csrf

<div class="mb-3">
    <label class="form-label">Nombre / Razón social</label>
    <input name="cli_nombre" class="form-control @error('cli_nombre') is-invalid @enderror"
           value="{{ old('cli_nombre', $cliente->cli_nombre ?? '') }}">
    @error('cli_nombre')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>

<div class="row g-3">
    <div class="col-md-6">
        <label class="form-label">RUC / Cédula</label>
        <input name="cli_ruc_ced" class="form-control @error('cli_ruc_ced') is-invalid @enderror"
               value="{{ old('cli_ruc_ced', $cliente->cli_ruc_ced ?? '') }}">
        @error('cli_ruc_ced')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-3">
        <label class="form-label">Teléfono</label>
        <input name="cli_telefono" class="form-control @error('cli_telefono') is-invalid @enderror"
               value="{{ old('cli_telefono', $cliente->cli_telefono ?? '') }}">
        @error('cli_telefono')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-3">
        <label class="form-label">Email</label>
        <input name="cli_mail" class="form-control @error('cli_mail') is-invalid @enderror"
               value="{{ old('cli_mail', $cliente->cli_mail ?? '') }}">
        @error('cli_mail')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
</div>

<div class="row g-3 mt-1">
    <div class="col-md-6">
        <label class="form-label">Ciudad</label>
        <input name="ciu_nombre" list="ciudadesList"
               class="form-control @error('ciu_nombre') is-invalid @enderror"
               value="{{ old('ciu_nombre', $cliente->ciudad->ciu_nombre ?? '') }}">
        <datalist id="ciudadesList">
            @foreach($ciudades as $c)
                <option value="{{ $c->ciu_nombre }}"></option>
            @endforeach
        </datalist>
        @error('ciu_nombre')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-6">
        <label class="form-label">Dirección</label>
        <input name="cli_direccion" class="form-control @error('cli_direccion') is-invalid @enderror"
               value="{{ old('cli_direccion', $cliente->cli_direccion ?? '') }}">
        @error('cli_direccion')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
</div>

<input type="hidden" name="cli_lat" id="cli_lat" value="{{ old('cli_lat', $cliente->cli_lat ?? '') }}">
<input type="hidden" name="cli_lng" id="cli_lng" value="{{ old('cli_lng', $cliente->cli_lng ?? '') }}">

<div class="mt-3">
    <div id="map" style="height: 360px; border-radius: 10px; overflow:hidden;"></div>
</div>

<button class="btn btn-primary mt-3">Guardar</button>
<a href="{{ route('clientes.index') }}" class="btn btn-outline-secondary mt-3">Cancelar</a>

@push('scripts')
    <script>
        (function () {
            const city = document.querySelector('input[name="ciu_nombre"]');
            const addr = document.querySelector('input[name="cli_direccion"]');
            const latI = document.getElementById('cli_lat');
            const lngI = document.getElementById('cli_lng');

            const initLat = parseFloat(latI.value) || -0.1806532;
            const initLng = parseFloat(lngI.value) || -78.4678382;

            const map = L.map('map').setView([initLat, initLng], latI.value && lngI.value ? 16 : 12);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19 }).addTo(map);

            let marker = null;
            if (latI.value && lngI.value) {
                marker = L.marker([initLat, initLng]).addTo(map);
            }

            let t = null;
            async function geocode() {
                const q = [addr.value, city.value, 'Ecuador'].filter(Boolean).join(', ').trim();
                if (!q) return;

                const url = 'https://nominatim.openstreetmap.org/search?format=json&limit=1&q=' + encodeURIComponent(q);
                const r = await fetch(url);
                const j = await r.json();
                if (!j || !j[0]) return;

                const lat = parseFloat(j[0].lat);
                const lng = parseFloat(j[0].lon);

                latI.value = lat;
                lngI.value = lng;

                if (!marker) marker = L.marker([lat, lng]).addTo(map);
                else marker.setLatLng([lat, lng]);

                map.setView([lat, lng], 16);
            }

            function schedule() {
                clearTimeout(t);
                t = setTimeout(() => { geocode().catch(()=>{}); }, 500);
            }

            city.addEventListener('input', schedule);
            addr.addEventListener('input', schedule);
        })();
    </script>
@endpush
