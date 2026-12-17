{{-- Canvas signature pad (finger, stylus or mouse). Stores a PNG data URL in the field state; no external library. --}}
<x-dynamic-component :component="$getFieldWrapperView()" :field="$field">
    <div
        x-data="{
            state: $wire.$entangle(@js($getStatePath())),
            drawing: false, ctx: null,
            init() { this.resize(); },
            // The pad usually sits in a hidden wizard step (offsetWidth = 0 at init), so it is (re)sized when first touched.
            resize() {
                const c = this.$refs.canvas;
                const ratio = window.devicePixelRatio || 1;
                if (c.offsetWidth === 0 || c.width === Math.round(c.offsetWidth * ratio)) return;
                c.width = Math.round(c.offsetWidth * ratio); c.height = 180 * ratio;
                this.ctx = c.getContext('2d'); this.ctx.setTransform(ratio, 0, 0, ratio, 0, 0);
                this.ctx.lineWidth = 2.4; this.ctx.lineCap = 'round'; this.ctx.strokeStyle = '#0F172A';
            },
            pos(e) { const r = this.$refs.canvas.getBoundingClientRect(); return [e.clientX - r.left, e.clientY - r.top]; },
            start(e) { this.resize(); this.drawing = true; const [x, y] = this.pos(e); this.ctx.beginPath(); this.ctx.moveTo(x, y); },
            move(e) { if (!this.drawing) return; const [x, y] = this.pos(e); this.ctx.lineTo(x, y); this.ctx.stroke(); },
            end() { if (!this.drawing) return; this.drawing = false; this.state = this.$refs.canvas.toDataURL('image/png'); },
            clear() { const c = this.$refs.canvas; if (this.ctx) this.ctx.clearRect(0, 0, c.width, c.height); this.state = null; },
        }"
        wire:ignore
    >
        <p class="text-sm text-gray-500" style="margin-bottom:6px">{{ __('admin.wizard.sign_here') }}</p>
        <canvas x-ref="canvas"
            style="width:100%;height:180px;background:#fff;border:2px dashed #94A3B8;border-radius:12px;touch-action:none;cursor:crosshair"
            @pointerdown.prevent="start($event)" @pointermove.prevent="move($event)" @pointerup="end()" @pointerleave="end()"></canvas>
        <x-filament::button type="button" color="gray" size="sm" x-on:click="clear()" style="margin-top:8px">{{ __('admin.wizard.clear') }}</x-filament::button>
    </div>
</x-dynamic-component>
