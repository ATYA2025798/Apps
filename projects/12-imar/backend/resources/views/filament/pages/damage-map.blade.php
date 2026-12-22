<x-filament-panels::page>
    <link rel="stylesheet" href="{{ asset('vendor/leaflet/leaflet.css') }}">
    <div x-data="imarMap(@js($this->points()), @js(['units' => __('admin.map.units'), 'unsafe' => __('admin.map.unsafe'), 'open' => __('admin.map.open')]))"
         x-on:imar-map-points.window="draw($event.detail.points)">
        <div class="im-tools" style="margin-bottom: 1rem">
            <label>{{ __('admin.fields.area') }}
                <select wire:model.live="areaId">
                    <option value="">{{ __('admin.board.all_areas') }}</option>
                    @foreach ($areas as $a)<option value="{{ $a->id }}">{{ $a->label() }}</option>@endforeach
                </select>
            </label>
            <label>{{ __('admin.fields.stage') }}
                <select wire:model.live="stage">
                    <option value="">{{ __('admin.map.all_stages') }}</option>
                    @foreach ($stages as $s)<option value="{{ $s->value }}">{{ $s->label() }}</option>@endforeach
                </select>
            </label>
            <p><b x-text="count"></b> {{ __('admin.map.buildings') }}</p>
            <div class="im-legend">
                @foreach ($legend as $d)<span><i style="background: {{ $d->hex() }}"></i>{{ $d->label() }}</span>@endforeach
                <span><i data-lit></i>{{ __('admin.map.unsafe') }}</span>
            </div>
        </div>
        <div wire:ignore><div id="imar-map" class="im-map"></div></div>
    </div>
    <script src="{{ asset('vendor/leaflet/leaflet.js') }}"></script>
    <script>
        function imarMap(initial, text) {
            return {
                map: null, layer: null, areaLayer: null, count: 0,
                init() {
                    this.map = L.map('imar-map').setView([31.45, 34.39], 12);
                    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; OpenStreetMap' }).addTo(this.map);
                    this.areaLayer = L.layerGroup().addTo(this.map);
                    this.layer = L.layerGroup().addTo(this.map);
                    // Far out the marks shrink and the area names step back; they would only cover each other.
                    const near = () => this.map.getZoom() >= 14;
                    const fit = () => {
                        this.map.getContainer().toggleAttribute('data-far', !near());
                        this.layer.eachLayer((m) => m.setStyle({ weight: m.options.lit ? (near() ? 3 : 1.5) : 1 }).setRadius((m.options.lit ? 7 : 5.5) * (near() ? 1 : .55)));
                    };
                    this.map.on('zoomend', fit);
                    this.fit = fit;
                    this.draw(initial);
                },
                draw(p) {
                    this.layer.clearLayers(); this.areaLayer.clearLayers();
                    p.areas.forEach((a) => {
                        if (a.polygon && a.polygon.length > 2) L.polygon(a.polygon, { color: '#9A3412', weight: 1.5, fillColor: '#9A3412', fillOpacity: .05 }).addTo(this.areaLayer);
                        if (a.lat) L.marker([a.lat, a.lng], { icon: L.divIcon({ className: '', html: '<span class="im-place"></span>' }) })
                            .addTo(this.areaLayer).getElement()?.querySelector('span')?.append(a.name);
                    });
                    const bounds = [];
                    // Lit homes are drawn last, so that nothing covers them.
                    [...p.buildings].sort((a, b) => a.unsafe - b.unsafe).forEach((b) => {
                        const m = L.circleMarker([b.lat, b.lng], { lit: b.unsafe, radius: 5.5, color: b.unsafe ? '#FBBF24' : '#FFFFFF', weight: b.unsafe ? 3 : 1, fillColor: b.color, fillOpacity: 1 });
                        const div = document.createElement('div');
                        div.style.display = 'contents';
                        const add = (tag, content, type) => { const e = document.createElement(tag); e.textContent = content; if (type) e.className = type; div.append(e); return e; };
                        add('b', b.code);
                        add('span', b.damage);
                        add('span', b.units + ' ' + text.units);
                        if (b.unsafe) add('span', text.unsafe, 'im-lit');
                        add('a', text.open).href = b.url;
                        m.bindPopup(div);
                        this.layer.addLayer(m);
                        bounds.push([b.lat, b.lng]);
                    });
                    this.count = p.buildings.length;
                    if (bounds.length) this.map.fitBounds(bounds, { padding: [20, 20], maxZoom: 17 });
                    this.fit();
                },
            };
        }
    </script>
</x-filament-panels::page>
