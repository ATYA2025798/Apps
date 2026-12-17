{{-- Canvas signature pad (finger, stylus or mouse). Stores a PNG data URL in the field state; no external library.
     The pad sits in a wizard step that is hidden (0 px wide) when the page loads, so its bitmap is sized by a
     ResizeObserver: when the step is shown, and whenever the pad's size changes (window resize, sidebar toggle).
     Each resize scales by devicePixelRatio and repaints the strokes already drawn, so nothing is lost. --}}
<x-dynamic-component :component="$getFieldWrapperView()" :field="$field">
    <div
        x-data="{
            state: $wire.$entangle(@js($getStatePath())),
            drawing: false, observer: null, onWindowResize: null,
            init() {
                this.$nextTick(() => this.resize());
                if (window.ResizeObserver) {
                    this.observer = new ResizeObserver(() => this.resize());
                    this.observer.observe(this.$refs.canvas);
                }
                this.onWindowResize = () => this.resize();
                window.addEventListener('resize', this.onWindowResize);
            },
            destroy() {
                if (this.observer) this.observer.disconnect();
                window.removeEventListener('resize', this.onWindowResize);
            },
            pen() {
                const ctx = this.$refs.canvas.getContext('2d');
                ctx.lineWidth = 2.4; ctx.lineCap = 'round'; ctx.lineJoin = 'round'; ctx.strokeStyle = '#0F172A';
                return ctx;
            },
            // Size the bitmap to the canvas' content box × devicePixelRatio. Returns false while the pad is hidden.
            resize() {
                const c = this.$refs.canvas;
                const w = c.clientWidth, h = c.clientHeight, ratio = window.devicePixelRatio || 1;
                if (w === 0 || h === 0) return false;
                const bw = Math.round(w * ratio), bh = Math.round(h * ratio);
                if (c.dataset.ready && c.width === bw && c.height === bh) return true;
                // keep what is already drawn: copy the old bitmap, or reload the saved PNG
                let old = null;
                const oldRatio = parseFloat(c.dataset.ratio || ratio);
                if (c.dataset.ready) {
                    old = document.createElement('canvas'); old.width = c.width; old.height = c.height;
                    old.getContext('2d').drawImage(c, 0, 0);
                }
                c.width = bw; c.height = bh; c.dataset.ready = '1'; c.dataset.ratio = ratio;
                const ctx = this.pen(); ctx.setTransform(ratio, 0, 0, ratio, 0, 0);
                if (old) {
                    ctx.drawImage(old, 0, 0, old.width / oldRatio, old.height / oldRatio);
                } else if (this.state) {
                    const img = new Image();
                    img.onload = () => this.pen().drawImage(img, 0, 0, img.width / ratio, img.height / ratio);
                    img.src = this.state;
                }
                return true;
            },
            // pointer position inside the content box (the 2 px border is outside the bitmap)
            pos(e) {
                const c = this.$refs.canvas, r = c.getBoundingClientRect();
                return [e.clientX - r.left - c.clientLeft, e.clientY - r.top - c.clientTop];
            },
            start(e) {
                if (!this.resize()) return;
                this.drawing = true;
                if (this.$refs.canvas.setPointerCapture) this.$refs.canvas.setPointerCapture(e.pointerId);
                const [x, y] = this.pos(e), ctx = this.pen();
                ctx.beginPath(); ctx.moveTo(x, y); ctx.lineTo(x + 0.01, y + 0.01); ctx.stroke();   // a tap leaves a dot
            },
            move(e) { if (!this.drawing) return; const [x, y] = this.pos(e), ctx = this.pen(); ctx.lineTo(x, y); ctx.stroke(); },
            end() { if (!this.drawing) return; this.drawing = false; this.state = this.$refs.canvas.toDataURL('image/png'); },
            clear() {
                const c = this.$refs.canvas;
                const ctx = this.pen(); ctx.save(); ctx.setTransform(1, 0, 0, 1, 0, 0); ctx.clearRect(0, 0, c.width, c.height); ctx.restore();
                this.state = null;
            },
        }"
        wire:ignore
    >
        <p class="text-sm text-gray-500" style="margin-bottom:6px">{{ __('admin.wizard.sign_here') }}</p>
        <canvas x-ref="canvas" data-signature-pad
            style="display:block;box-sizing:border-box;width:100%;height:180px;background:#fff;border:2px dashed #94A3B8;border-radius:12px;touch-action:none;cursor:crosshair"
            @pointerdown.prevent="start($event)" @pointermove.prevent="move($event)" @pointerup="end()" @pointercancel="end()" @pointerleave="end()"></canvas>
        <x-filament::button type="button" color="gray" size="sm" x-on:click="clear()" style="margin-top:8px">{{ __('admin.wizard.clear') }}</x-filament::button>
    </div>
</x-dynamic-component>
