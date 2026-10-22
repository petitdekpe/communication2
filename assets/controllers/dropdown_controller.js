import { Controller } from '@hotwired/stimulus';

/*
 * Drop-down menu of the main navigation: opens on hover (mouse) or click/Enter (touch, keyboard),
 * closes on Escape, on mouse leave and on a click outside.
 */
export default class extends Controller {
    static targets = ['button', 'panel'];

    connect() {
        this.onOutsideClick = (event) => {
            if (!this.element.contains(event.target)) {
                this.close();
            }
        };
        document.addEventListener('click', this.onOutsideClick);
        this.element.addEventListener('focusout', (event) => {
            if (!this.element.contains(event.relatedTarget)) {
                this.close();
            }
        });
    }

    disconnect() {
        document.removeEventListener('click', this.onOutsideClick);
    }

    toggle(event) {
        const isOpen = this.element.classList.contains('is-open');
        // With a mouse the menu is already open on hover: a click must not close it again.
        if (isOpen && event?.detail > 0 && window.matchMedia('(hover: hover)').matches) {
            return;
        }
        isOpen ? this.close() : this.open();
    }

    open(event) {
        // Hover only opens with a real mouse; touch devices use the click.
        if (event?.type === 'mouseenter' && !window.matchMedia('(hover: hover)').matches) {
            return;
        }
        this.element.classList.add('is-open');
        this.buttonTarget.setAttribute('aria-expanded', 'true');
    }

    close(event) {
        if (!this.element.classList.contains('is-open')) {
            return;
        }
        this.element.classList.remove('is-open');
        this.buttonTarget.setAttribute('aria-expanded', 'false');
        if (event?.type === 'keydown') {
            this.buttonTarget.focus();
        }
    }
}
