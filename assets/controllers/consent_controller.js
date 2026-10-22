import { Controller } from '@hotwired/stimulus';

/*
 * Keeps a submit button disabled until the consent checkbox is ticked.
 */
export default class extends Controller {
    static targets = ['checkbox', 'submit'];

    connect() {
        this.update();
    }

    update() {
        this.submitTarget.disabled = !this.checkboxTarget.checked;
    }
}
