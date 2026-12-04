/**
 * Depth on the login / exam-login pages (layouts/auth.blade.php).
 *
 * Every element with data-depth drifts against the pointer: a positive depth
 * moves opposite to it (cards, nearer = bigger number), a negative depth moves
 * with it (the aurora behind, so it reads as farther away). Only transform is
 * written, in one requestAnimationFrame loop that sleeps once the layers have
 * caught up with the pointer.
 *
 * Off for reduced motion and for touch screens (the mobile strip gets a
 * scroll-driven shift in CSS instead).
 */
const DRIFT_X = 10; // px a depth-1 layer travels at the edge of the window
const DRIFT_Y = 8;
const EASE = 0.08; // 0..1, share of the remaining distance covered per frame

document.addEventListener('alpine:init', () => {
    Alpine.data('loginParallax', () => ({
        layers: [],
        targetX: 0,
        targetY: 0,
        x: 0,
        y: 0,
        frameId: null,
        onMove: null,
        onLeave: null,

        init() {
            const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            const finePointer = window.matchMedia('(hover: hover) and (pointer: fine)').matches;

            if (reduceMotion || ! finePointer) {
                return;
            }

            this.layers = [...this.$root.querySelectorAll('[data-depth]')]
                .map((el) => ({ el, depth: parseFloat(el.dataset.depth) }))
                .filter(({ depth }) => Number.isFinite(depth));

            if (this.layers.length === 0) {
                return;
            }

            this.layers.forEach(({ el }) => { el.style.willChange = 'transform'; });

            this.onMove = (event) => {
                this.targetX = (event.clientX / window.innerWidth - 0.5) * 2;
                this.targetY = (event.clientY / window.innerHeight - 0.5) * 2;
                this.schedule();
            };
            this.onLeave = () => {
                this.targetX = 0;
                this.targetY = 0;
                this.schedule();
            };

            window.addEventListener('pointermove', this.onMove, { passive: true });
            document.documentElement.addEventListener('pointerleave', this.onLeave);
        },

        schedule() {
            if (this.frameId === null) {
                this.frameId = requestAnimationFrame(() => this.frame());
            }
        },

        frame() {
            this.frameId = null;
            this.x += (this.targetX - this.x) * EASE;
            this.y += (this.targetY - this.y) * EASE;

            for (const { el, depth } of this.layers) {
                const dx = (-this.x * depth * DRIFT_X).toFixed(2);
                const dy = (-this.y * depth * DRIFT_Y).toFixed(2);
                el.style.transform = `translate3d(${dx}px, ${dy}px, 0)`;
            }

            if (Math.abs(this.targetX - this.x) > 0.001 || Math.abs(this.targetY - this.y) > 0.001) {
                this.schedule();
            }
        },

        destroy() {
            if (this.onMove) {
                window.removeEventListener('pointermove', this.onMove);
                document.documentElement.removeEventListener('pointerleave', this.onLeave);
            }

            if (this.frameId !== null) {
                cancelAnimationFrame(this.frameId);
            }
        },
    }));
});
