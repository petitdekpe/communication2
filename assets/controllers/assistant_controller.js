import { Controller } from '@hotwired/stimulus';

/*
 * Chat bubble of the AI assistant. The element is "turbo permanent", so the conversation
 * stays open while the visitor follows the links it gives.
 */
export default class extends Controller {
    static targets = ['panel', 'toggle', 'log', 'input', 'submit'];
    static values = { url: String };

    initialize() {
        this.history = [];
    }

    toggle() {
        this.panelTarget.hidden = !this.panelTarget.hidden;
        this.toggleTarget.setAttribute('aria-expanded', String(!this.panelTarget.hidden));
        (this.panelTarget.hidden ? this.toggleTarget : this.inputTarget).focus();
    }

    async send(event) {
        event.preventDefault();
        const question = this.inputTarget.value.trim();
        if (!question || this.busy) {
            return;
        }

        this.busy = true;
        this.submitTarget.disabled = true;
        this.inputTarget.value = '';
        this.add('user', question);
        this.history.push({ role: 'user', content: question });
        const bubble = this.add('assistant', 'Un instant…');

        try {
            const response = await fetch(this.urlValue, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ messages: this.history.slice(-9) }),
            });
            const data = await response.json();
            if (!response.ok) {
                throw new Error(data.error);
            }
            this.history.push({ role: 'assistant', content: data.answer });
            this.render(bubble, data.answer);
        } catch (error) {
            this.history.pop();
            bubble.textContent = error.message || 'Connexion impossible, veuillez réessayer.';
        } finally {
            this.busy = false;
            this.submitTarget.disabled = false;
            this.logTarget.scrollTop = bubble.offsetTop - 16;
        }
    }

    add(role, text) {
        const bubble = document.createElement('p');
        bubble.className = role === 'user'
            ? 'ml-8 self-end whitespace-pre-line rounded-2xl bg-primary px-4 py-2.5 text-on-primary'
            : 'mr-8 self-start whitespace-pre-line rounded-2xl bg-surface px-4 py-2.5 text-ink';
        bubble.textContent = text;
        this.logTarget.append(bubble);
        this.logTarget.scrollTop = this.logTarget.scrollHeight;
        return bubble;
    }

    /* Text only, except Markdown links to this site or to a .bj site. */
    render(bubble, answer) {
        bubble.textContent = '';
        answer.replaceAll('**', '').split(/(\[[^\]]+\]\([^)\s]+\))/).forEach((part) => {
            const match = part.match(/^\[([^\]]+)\]\(([^)\s]+)\)$/);
            const url = match && new URL(match[2], window.location.origin);
            const trusted = url && (url.origin === window.location.origin || (url.protocol === 'https:' && url.hostname.endsWith('.bj')));
            if (!trusted) {
                bubble.append(match ? match[1] : part);
                return;
            }
            const link = document.createElement('a');
            link.href = url.href;
            link.textContent = match[1];
            link.className = 'font-bold text-primary underline';
            if (url.origin !== window.location.origin) {
                link.target = '_blank';
                link.rel = 'noopener';
            }
            bubble.append(link);
        });
    }
}
