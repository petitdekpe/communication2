import { Controller } from '@hotwired/stimulus';

/*
 * Site header: collapses the top bar on scroll, toggles the mobile menu and the search panel.
 */
export default class extends Controller {
    static targets = ['menu', 'menuButton', 'search', 'searchInput', 'openIcon', 'closeIcon'];

    connect() {
        this.onScroll = () => this.element.classList.toggle('is-scrolled', window.scrollY > 10);
        this.onKeydown = (event) => {
            if (event.key === 'Escape') {
                this.closeAll();
            }
        };
        window.addEventListener('scroll', this.onScroll, { passive: true });
        document.addEventListener('keydown', this.onKeydown);
        this.onScroll();
    }

    disconnect() {
        window.removeEventListener('scroll', this.onScroll);
        document.removeEventListener('keydown', this.onKeydown);
    }

    toggleMenu() {
        const open = this.menuTarget.hidden;
        this.menuTarget.hidden = !open;
        this.menuButtonTarget.setAttribute('aria-expanded', String(open));
        this.openIconTarget.hidden = open;
        this.closeIconTarget.hidden = !open;
    }

    toggleSearch() {
        const open = this.searchTarget.hidden;
        this.searchTarget.hidden = !open;
        if (open) {
            this.searchInputTarget.focus();
        }
    }

    closeAll() {
        if (this.hasSearchTarget) {
            this.searchTarget.hidden = true;
        }
        if (this.hasMenuTarget && !this.menuTarget.hidden) {
            this.toggleMenu();
        }
    }
}
