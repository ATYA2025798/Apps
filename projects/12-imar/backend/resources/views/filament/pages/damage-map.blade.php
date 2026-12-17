<x-filament-panels::page>
    <link rel="stylesheet" href="{{ asset('vendor/leaflet/leaflet.css') }}">
    <div x-data="imarMap(@js($this->points()), @js(__('admin.map.units')), @js(__('admin.map.unsafe')), @js(__('admin.map.open')))" x-init="init()"
         x-on:imar-map-points.window="draw($event.detail.points)">
        <div style="display:flex;flex-wrap:wrap;gap:.75rem;align-items:center;margin-bottom:.6rem;font-size:.88rem">
            <label>{{ __('admin.fields.area') }}
                <select wire:model.live="areaId" style="border:1px solid rgb(120 113 108 / .35);border-radius:.5rem;padding:.25rem .5rem;background:transparent">
                    <option value="">{{ __('admin.board.all_areas') }}</option>
                    @foreach ($areas as $a)<option value="{{ $a->id }}">{{ $a->label() }}</option>@endforeach
                </select>
            </label>
            <label>{{ __('admin.fields.stage') }}
                <select wire:model.live="stage" style="border:1px solid rgb(120 113 108 / .35);border-radius:.5rem;padding:.25rem .5rem;background:transparent">
                    <option value="">{{ __('admin.map.all_stages') }}</option>
                    @foreach ($stages as $s)<option value="{{ $s->value }}">{{ $s->label() }}</option>@endforeach
                </select>
            </label>
            <span style="display:flex;gap:.6rem;flex-wrap:wrap">
                @foreach ($legend as $d)
                    <span><i style="display:inline-block;width:.7rem;height:.7rem;border-radius:99px;background:{{ $d->hex() }};margin-inline-end:.25rem"></i>{{ $d->label() }}</span>
                @endforeach
                <span><i style="display:inline-block;width:.7rem;height:.7rem;border-radius:99px;border:2px solid #FBBF24;margin-inline-end:.25rem"></i>{{ __('admin.map.unsafe') }}</span>
            </span>
            <span style="opacity:.75">· <b x-text="count"></b> {{ __('admin.map.buildings') }}</span>
        </div>
        <div wire:ignore id="imar-map" style="height: 72vh; border-radius: 1rem; z-index: 0;"></div>
    </div>
    <script src="{{ asset('vendor/leaflet/leaflet.js') }}"></script>
    <script>
        function imarMap(initial, unitsText, unsafeText, openText) {
            return {
                map: null, layer: null, areaLayer: null, count: 0,
                init() {
                    this.map = L.map('imar-map').setView([31.45, 34.39], 12);
                    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; OpenStreetMap' }).addTo(this.map);
                    this.areaLayer = L.layerGroup().addTo(this.map);
                    this.layer = L.layerGroup().addTo(this.map);
                    this.draw(initial);
                },
                draw(p) {
                    this.layer.clearLayers(); this.areaLayer.clearLayers();
                    p.areas.forEach((a) => {
                        if (a.polygon && a.polygon.length > 2) L.polygon(a.polygon, { color: '#9A3412', weight: 1, fillColor: '#FBBF24', fillOpacity: .06 }).addTo(this.areaLayer);
                        if (a.lat) L.marker([a.lat, a.lng], { icon: L.divIcon({ className: '', html: '<span style="font:600 11px Tajawal,sans-serif;background:#fff;border:1px solid #9A3412;border-radius:6px;padding:0 4px;white-space:nowrap"></span>' }) })
                            .addTo(this.areaLayer).getElement()?.querySelector('span')?.append(a.name);
                    });
                    const bounds = [];
                    p.buildings.forEach((b) => {
                        const m = L.circleMarker([b.lat, b.lng], { radius: 6, color: b.unsafe ? '#FBBF24' : '#1C1917', weight: b.unsafe ? 3 : 1, fillColor: b.color, fillOpacity: .9 });
                        const div = document.createElement('div');
                        div.innerHTML = '<b></b><br><span></span><br><small></small><br><a target="_self"></a>';
                        div.querySelector('b').textContent = b.code;
                        div.querySelector('span').textContent = b.damage + ' · ' + b.units + ' ' + unitsText;
                        div.querySelector('small').textContent = b.unsafe ? unsafeText : '';
                        const link = div.querySelector('a'); link.href = b.url; link.textContent = openText;
                        m.bindPopup(div);
                        this.layer.addLayer(m);
                        bounds.push([b.lat, b.lng]);
                    });
                    this.count = p.buildings.length;
                    if (bounds.length) this.map.fitBounds(bounds, { padding: [20, 20], maxZoom: 17 });
                },
            };
        }
    </script>
</x-filament-panels::page>
