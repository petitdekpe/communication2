import { Controller } from '@hotwired/stimulus';

/*
 * Fades in every [data-reveal] element inside the controller once it enters the viewport.
 * An optional data-reveal-delay="0.1" (seconds) staggers siblings.
 */
export default class extends Controller {
    connect() {
        const elements = this.element.querySelectorAll('[data-reveal]');

        if (!('IntersectionObserver' in window)) {
            elements.forEach((el) => el.classList.add('is-visible'));
            return;
        }

        this.observer = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    this.observer.unobserve(entry.target);
                }
            });
        }, { rootMargin: '0px 0px -60px 0px' });

        elements.forEach((el) => {
            if (el.dataset.revealDelay) {
                el.style.setProperty('--reveal-delay', `${el.dataset.revealDelay}s`);
            }
            this.observer.observe(el);
        });
    }

    disconnect() {
        this.observer?.disconnect();
    }
}
