import { Controller } from '@hotwired/stimulus';

/*
 * Full-width carousel of the home page hero. The track is a native scroll-snap container
 * (swipe works out of the box on touch screens); this controller adds the arrows, the dots,
 * the autoplay and a pause button. Autoplay stops on keyboard focus and touch; when the
 * visitor prefers reduced motion, slides still change but without the sliding animation.
 */
export default class extends Controller {
    static targets = ['track', 'slide', 'dot', 'toggle'];
    static values = { interval: { type: Number, default: 6500 } };

    connect() {
        this.index = 0;
        this.paused = false;
        this.reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        this.frame = null;
        this.onScroll = () => {
            cancelAnimationFrame(this.frame);
            this.frame = requestAnimationFrame(() => this.sync());
        };
        this.onVisibility = () => (document.hidden ? this.stop() : this.start());

        this.trackTarget.addEventListener('scroll', this.onScroll, { passive: true });
        document.addEventListener('visibilitychange', this.onVisibility);
        this.sync();
        this.renderToggle();
        this.start();
    }

    disconnect() {
        this.stop();
        cancelAnimationFrame(this.frame);
        this.trackTarget.removeEventListener('scroll', this.onScroll);
        document.removeEventListener('visibilitychange', this.onVisibility);
    }

    next() {
        this.go(this.index + 1);
    }

    previous() {
        this.go(this.index - 1);
    }

    goTo(event) {
        this.go(Number(event.params.index));
    }

    go(index) {
        const count = this.slideTargets.length;
        this.index = (index + count) % count;
        this.trackTarget.scrollTo({ left: this.index * this.trackTarget.clientWidth, behavior: this.reducedMotion ? 'instant' : 'smooth' });
    }

    toggle() {
        this.paused = !this.paused;
        this.renderToggle();
        this.paused ? this.stop() : this.start();
    }

    // A mouse click also focuses the arrows and dots: only keyboard navigation pauses.
    focus(event) {
        if (event.target.matches(':focus-visible')) {
            this.stop();
        }
    }

    start() {
        this.stop();
        if (this.paused || this.slideTargets.length < 2 || document.hidden) {
            return;
        }
        this.timer = setInterval(() => this.next(), this.intervalValue);
    }

    stop() {
        clearInterval(this.timer);
        this.timer = null;
    }

    sync() {
        const width = this.trackTarget.clientWidth || 1;
        this.index = Math.round(this.trackTarget.scrollLeft / width);
        this.dotTargets.forEach((dot, i) => {
            const active = i === this.index;
            dot.classList.toggle('is-active', active);
            active ? dot.setAttribute('aria-current', 'true') : dot.removeAttribute('aria-current');
        });
    }

    renderToggle() {
        if (!this.hasToggleTarget) {
            return;
        }
        this.toggleTarget.setAttribute('aria-pressed', String(this.paused));
        this.toggleTarget.setAttribute('aria-label', this.paused ? 'Reprendre le défilement' : 'Mettre en pause le défilement');
        this.toggleTarget.querySelectorAll('[data-state]').forEach((icon) => {
            icon.hidden = icon.dataset.state !== (this.paused ? 'play' : 'pause');
        });
    }
}
