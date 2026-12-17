<x-filament-panels::page>
    <link rel="stylesheet" href="{{ asset('vendor/leaflet/leaflet.css') }}">
    <div x-data="wasselLiveMap(@js($this->points()), @js(__('admin.map.none')))" x-init="init()"
         x-on:wassel:dispatch.window="if ($event.detail.event === 'driver.moved' || $event.detail.event === 'order.changed') refresh()">
        <p class="text-sm opacity-75" style="margin-bottom:.5rem">{{ __('admin.map.help', ['minutes' => config('wassel.location_fresh_minutes')]) }}
            · <b x-text="count"></b> {{ __('admin.map.on_the_way') }}</p>
        <div wire:ignore id="wassel-map" style="height: 70vh; border-radius: 1rem; z-index: 0;"></div>
    </div>
    <script src="{{ asset('vendor/leaflet/leaflet.js') }}"></script>
    <script>
        function wasselLiveMap(initial, noneText) {
            return {
                map: null, layer: null, count: 0,
                init() {
                    this.map = L.map('wassel-map').setView([31.515, 34.46], 13);
                    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 18, attribution: '&copy; OpenStreetMap' }).addTo(this.map);
                    initial.zones.forEach((z) => {
                        if (z.polygon && z.polygon.length > 2) L.polygon(z.polygon, { color: '#0A0A0A', weight: 1, fillColor: '#FACC15', fillOpacity: .08 }).addTo(this.map);
                        L.marker([z.lat, z.lng], { icon: L.divIcon({ className: '', html: '<span style="font:600 11px Cairo,sans-serif;background:#fff;border:1px solid #0A0A0A;border-radius:6px;padding:0 4px;white-space:nowrap">' + z.name + '</span>' }) }).addTo(this.map);
                    });
                    this.layer = L.layerGroup().addTo(this.map);
                    this.draw(initial.drivers);
                    setInterval(() => this.refresh(), 15000);
                },
                refresh() { this.$wire.points().then((p) => this.draw(p.drivers)); },
                draw(drivers) {
                    this.layer.clearLayers();
                    this.count = drivers.length;
                    drivers.forEach((d) => {
                        const m = L.circleMarker([d.lat, d.lng], { radius: 10, color: '#0A0A0A', weight: 3, fillColor: '#FACC15', fillOpacity: 1 });
                        const div = document.createElement('div');
                        div.innerHTML = '<b></b><br><span></span><br><small></small>';
                        div.querySelector('b').textContent = d.name; div.querySelector('span').textContent = d.orders; div.querySelector('small').textContent = d.ago;
                        m.bindPopup(div).bindTooltip(d.name, { permanent: true, direction: 'top', offset: [0, -10] });
                        this.layer.addLayer(m);
                    });
                },
            };
        }
    </script>
</x-filament-panels::page>
