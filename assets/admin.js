/*
 * Administration: rich text editor, form steps, delete confirmation, palette editor, small helpers.
 * Everything degrades gracefully: without JavaScript, forms still post and links still work.
 */
import 'trix';

// ---------------------------------------------------------------- Rich text (Trix)
// Images and attachments are not supported: text formatting only.
document.addEventListener('trix-file-accept', (event) => event.preventDefault());

let richTextCount = 0;
function initRichText(root = document) {
    root.querySelectorAll('textarea[data-richtext]:not([data-richtext-ready])').forEach((textarea) => {
        // Skip the hidden prototype of collections: it is initialised when a row is added.
        if (textarea.closest('[data-prototype-holder]')) {
            return;
        }
        textarea.dataset.richtextReady = '1';
        textarea.classList.add('adm-richtext-source');
        textarea.id = textarea.id || `adm-rt-${++richTextCount}`;
        const editor = document.createElement('trix-editor');
        editor.setAttribute('input', textarea.id);
        editor.setAttribute('aria-label', textarea.closest('.adm-field')?.querySelector('label')?.textContent?.trim() || 'Texte');
        textarea.insertAdjacentElement('afterend', editor);
    });
}

// ---------------------------------------------------------------- Steps / tabs / review
function initSteps() {
    document.querySelectorAll('form[data-steps="1"]').forEach((form) => {
        const tabs = [...form.querySelectorAll('[data-step-tab]')];
        const panels = [...form.querySelectorAll('.adm-panel[data-step]')];
        const prev = form.querySelector('[data-step-prev]');
        const next = form.querySelector('[data-step-next]');
        const wizard = form.dataset.wizard === '1';
        if (!tabs.length) {
            return;
        }
        let current = 0;
        const order = tabs.map((tab) => tab.dataset.stepTab);

        function show(key) {
            const index = order.indexOf(String(key));
            if (index < 0) {
                return;
            }
            current = index;
            tabs.forEach((tab, i) => tab.classList.toggle('is-active', i === index));
            panels.forEach((panel) => { panel.hidden = panel.dataset.step !== String(key); });
            if (prev) { prev.hidden = index === 0; }
            if (next) { next.hidden = index === order.length - 1; }
            if (String(key) === 'review') {
                buildReview(form);
            }
            form.querySelector('.adm-steps')?.scrollIntoView({ block: 'nearest' });
        }

        tabs.forEach((tab) => tab.addEventListener('click', () => show(tab.dataset.stepTab)));
        prev?.addEventListener('click', () => show(order[Math.max(0, current - 1)]));
        next?.addEventListener('click', () => show(order[Math.min(order.length - 1, current + 1)]));

        // Open on the first step that holds an error, and flag the tabs concerned.
        let firstError = null;
        panels.forEach((panel) => {
            if (panel.querySelector('.has-error')) {
                const tab = tabs.find((t) => t.dataset.stepTab === panel.dataset.step);
                tab?.classList.add('has-error');
                firstError ??= panel.dataset.step;
            }
        });
        show(firstError ?? order[0]);
        if (!wizard && prev) { prev.hidden = true; }
    });
}

function buildReview(form) {
    const target = form.querySelector('[data-review]');
    if (!target) {
        return;
    }
    const rows = [];
    form.querySelectorAll('.adm-panel[data-step-name] .adm-field').forEach((field) => {
        const label = field.querySelector(':scope > label, .adm-switch-text')?.textContent?.replace('*', '').trim();
        if (!label) {
            return;
        }
        let value = '';
        const input = field.querySelector('input:not([type=hidden]), select, textarea');
        if (field.classList.contains('adm-field-switch')) {
            value = field.querySelector('input').checked ? 'Oui' : 'Non';
        } else if (field.querySelector('.adm-checks')) {
            value = [...field.querySelectorAll('.adm-checks input:checked')].map((c) => c.nextElementSibling?.textContent.trim()).join(', ');
        } else if (input?.type === 'file') {
            value = input.files?.[0]?.name || field.closest('.adm-col')?.querySelector('.adm-current a')?.textContent?.trim() || '';
        } else if (input?.tagName === 'SELECT') {
            value = input.selectedOptions[0]?.textContent.trim() || '';
        } else if (input?.matches('textarea[data-richtext]')) {
            const div = document.createElement('div');
            div.innerHTML = input.value;
            value = div.textContent.trim().replace(/\s+/g, ' ');
            value = value.length > 220 ? `${value.slice(0, 220)}…` : value;
        } else if (input) {
            value = input.value.trim();
        }
        rows.push([label, value]);
    });

    const dl = document.createElement('dl');
    rows.forEach(([label, value]) => {
        const row = document.createElement('div');
        row.className = 'adm-review-row';
        const dt = document.createElement('dt');
        dt.textContent = label;
        const dd = document.createElement('dd');
        if (value) { dd.textContent = value; } else { dd.className = 'adm-muted'; dd.textContent = '—'; }
        row.append(dt, dd);
        dl.append(row);
    });
    const note = document.createElement('p');
    note.className = 'adm-review-note';
    note.textContent = 'Relisez les informations ci-dessous, puis enregistrez.';
    target.replaceChildren(note, dl);
}

// ---------------------------------------------------------------- Delete confirmation
function initConfirm() {
    const dialog = document.getElementById('adm-confirm');
    if (!dialog || typeof dialog.showModal !== 'function') {
        return;
    }
    const form = dialog.querySelector('form');
    document.addEventListener('click', (event) => {
        const button = event.target.closest('[data-confirm-delete]');
        if (button) {
            form.action = button.dataset.url;
            form.querySelector('[name=_token]').value = button.dataset.token;
            dialog.querySelector('[data-confirm-label]').textContent = button.dataset.label;
            dialog.showModal();
        } else if (event.target.closest('[data-confirm-cancel]') || event.target === dialog) {
            dialog.close();
        }
    });
}

// ---------------------------------------------------------------- Collections (page boxes)
function initCollections() {
    document.addEventListener('click', (event) => {
        const add = event.target.closest('[data-collection-add]');
        if (add) {
            const container = add.previousElementSibling;
            const index = Number(container.dataset.index || container.children.length);
            container.dataset.index = String(index + 1);
            const holder = document.createElement('div');
            holder.innerHTML = container.dataset.prototype.replaceAll('__name__', String(index));
            const item = holder.firstElementChild;
            container.append(item);
            initRichText(item);
            item.querySelector('input[type=text]')?.focus();
            return;
        }
        const remove = event.target.closest('[data-collection-remove]');
        if (remove) {
            remove.closest('[data-collection-item]').remove();
        }
    });
}

// ---------------------------------------------------------------- Long checkbox lists get a filter box
function initChecklists() {
    document.querySelectorAll('.adm-checks').forEach((list) => {
        const items = [...list.querySelectorAll('.adm-check')];
        if (items.length < 8 || list.dataset.ready) {
            return;
        }
        list.dataset.ready = '1';
        list.classList.add('is-list');
        const search = document.createElement('input');
        search.type = 'search';
        search.placeholder = 'Filtrer la liste…';
        search.className = 'adm-checksearch';
        search.setAttribute('aria-label', 'Filtrer la liste');
        search.addEventListener('input', () => {
            const q = search.value.trim().toLowerCase();
            items.forEach((item) => { item.hidden = q !== '' && !item.textContent.toLowerCase().includes(q); });
        });
        list.insertAdjacentElement('beforebegin', search);
    });
}

// ---------------------------------------------------------------- Slug suggestion
function slugify(text) {
    return text.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '').slice(0, 120);
}
function initSlugs() {
    document.querySelectorAll('input[id$="_slug"]').forEach((slug) => {
        const title = document.querySelector(`#${slug.id.replace(/_slug$/, '_title')}`);
        if (!title || slug.value !== '') {
            return;
        }
        let touched = false;
        slug.addEventListener('input', () => { touched = slug.value !== ''; });
        title.addEventListener('input', () => { if (!touched) { slug.placeholder = slugify(title.value); } });
    });
}

// ---------------------------------------------------------------- Image preview before saving
function initPreviews() {
    document.addEventListener('change', (event) => {
        const input = event.target;
        if (!(input instanceof HTMLInputElement) || input.type !== 'file' || input.dataset.preview !== '1') {
            return;
        }
        input.parentElement.querySelector('.adm-preview')?.remove();
        const file = input.files?.[0];
        if (file && file.type.startsWith('image/')) {
            const img = document.createElement('img');
            img.className = 'adm-preview';
            img.alt = '';
            img.src = URL.createObjectURL(file);
            input.insertAdjacentElement('afterend', img);
        }
    });
}

// ---------------------------------------------------------------- Palette editor (Apparence → Couleurs)
const COLOR_FIELDS = ['primaryColor', 'accentColor', 'highlightColor', 'surfaceColor', 'cardColor', 'borderColor'];
const PREVIEW_VARS = { primaryColor: '--p', accentColor: '--a', highlightColor: '--h', surfaceColor: '--s', cardColor: '--c', borderColor: '--l' };
const PRESETS = [{ name: 'Charte du ministère', colors: ['#162233', '#fcd116', '#e8112d', '#f8f7f2', '#ffffff', '#d9e2de'] }];

function normalizeHex(value) {
    let hex = String(value || '').trim().replace(/^#/, '');
    if (/^[0-9a-f]{3}$/i.test(hex)) {
        hex = hex.split('').map((c) => c + c).join('');
    }
    return /^[0-9a-f]{6}$/i.test(hex) ? `#${hex.toLowerCase()}` : null;
}

function initPalette() {
    const inputs = {};
    COLOR_FIELDS.forEach((name) => { inputs[name] = document.querySelector(`input[name$="[${name}]"]`); });
    if (!inputs.primaryColor || document.getElementById('adm-palette')) {
        return;
    }
    const logo = document.querySelector('.adm-brand img')?.getAttribute('src') || '';

    const panel = document.createElement('div');
    panel.id = 'adm-palette';
    panel.className = 'adm-palette';
    panel.innerHTML = `
        <span class="adm-palette-label">Palette prête à l'emploi</span>
        <div data-presets></div>
        <span class="adm-palette-label">Aperçu</span>
        <div class="adm-preview" aria-hidden="true">
            <div class="adm-pv-top"><span>Espace presse</span><span>Agenda</span><b>FR</b></div>
            <div class="adm-pv-head"><img src="${logo}" alt=""><span>Le ministère</span><span>Actualités</span><span>Documents</span></div>
            <div class="adm-pv-body">
                <div>
                    <div class="adm-pv-title">La voix de <em>l'action publique.</em></div>
                    <p class="adm-pv-text">Garantir une information fiable et moderniser nos médias.</p>
                    <span class="adm-pv-btn">Dernières actualités</span><span class="adm-pv-btn is-accent">S'abonner</span>
                </div>
                <div class="adm-pv-card"><span>Communiqué</span><strong>Lancement du fonds d'appui aux médias</strong></div>
            </div>
        </div>`;
    const preview = panel.querySelector('.adm-preview');
    const swatches = {};

    const update = () => {
        COLOR_FIELDS.forEach((name) => {
            const input = inputs[name];
            if (!input) { return; }
            const hex = normalizeHex(input.value);
            input.classList.toggle('is-invalid', input.value !== '' && !hex);
            if (hex) {
                preview.style.setProperty(PREVIEW_VARS[name], hex);
                swatches[name].value = hex;
            }
        });
    };

    COLOR_FIELDS.forEach((name) => {
        const input = inputs[name];
        if (!input) { return; }
        const group = document.createElement('div');
        group.className = 'adm-hex-group';
        const swatch = document.createElement('input');
        swatch.type = 'color';
        swatch.className = 'adm-hex-swatch';
        swatch.title = 'Choisir dans le nuancier';
        swatch.setAttribute('aria-label', 'Nuancier');
        swatch.value = normalizeHex(input.value) || input.dataset.default || '#000000';
        input.parentNode.insertBefore(group, input);
        group.append(swatch, input);
        swatches[name] = swatch;
        swatch.addEventListener('input', () => { input.value = swatch.value; update(); });
        input.addEventListener('input', update);
        input.addEventListener('blur', () => { const hex = normalizeHex(input.value); if (hex) { input.value = hex; } update(); });
    });

    const list = panel.querySelector('[data-presets]');
    PRESETS.forEach((preset) => {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'adm-preset';
        button.innerHTML = `<span>${preset.colors.slice(0, 4).map((c) => `<i style="background:${c}"></i>`).join('')}</span> ${preset.name}`;
        button.addEventListener('click', () => {
            COLOR_FIELDS.forEach((name, i) => { if (inputs[name]) { inputs[name].value = preset.colors[i]; } });
            update();
        });
        list.append(button);
    });
    update();

    const panelHost = inputs.primaryColor.closest('.adm-panel');
    panelHost?.insertBefore(panel, panelHost.firstElementChild);
}

// ---------------------------------------------------------------- Misc
function initMisc() {
    document.addEventListener('click', (event) => {
        if (event.target.closest('[data-nav-toggle]')) {
            document.body.classList.toggle('nav-open');
        }
        const dismiss = event.target.closest('[data-dismiss]');
        if (dismiss) {
            dismiss.closest('.adm-flash').remove();
        }
        if (!event.target.closest('.adm-user')) {
            document.querySelector('.adm-user')?.removeAttribute('open');
        }
    });
    document.addEventListener('change', (event) => {
        if (event.target.matches('[data-autosubmit]')) {
            event.target.form.requestSubmit();
        }
    });
}

function init() {
    initRichText();
    initSteps();
    initChecklists();
    initSlugs();
}

initConfirm();
initCollections();
initPreviews();
initMisc();
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => { init(); initPalette(); });
} else {
    init();
    initPalette();
}
