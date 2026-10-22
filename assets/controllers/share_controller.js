import { Controller } from '@hotwired/stimulus';

/*
 * "Partager" / "Imprimer" buttons of the article page.
 */
export default class extends Controller {
    static values = { title: String };
    static targets = ['label'];

    async share() {
        const data = { title: this.titleValue || document.title, url: window.location.href };

        if (navigator.share) {
            try {
                await navigator.share(data);
            } catch {
                // Sharing cancelled by the user.
            }
            return;
        }

        try {
            await navigator.clipboard.writeText(data.url);
            this.flash('Lien copié');
        } catch {
            window.prompt('Copiez le lien de la page :', data.url);
        }
    }

    print() {
        window.print();
    }

    flash(text) {
        if (!this.hasLabelTarget) {
            return;
        }
        const original = this.labelTarget.textContent;
        this.labelTarget.textContent = text;
        setTimeout(() => (this.labelTarget.textContent = original), 2000);
    }
}
