/*
 * "Apparence et couleurs" admin page: hexadecimal color fields with a synchronized swatch,
 * palette presets and a live preview of the public site colors.
 */
(function () {
    const FIELDS = ['primaryColor', 'accentColor', 'highlightColor', 'inkColor', 'mutedColor', 'surfaceColor', 'cardColor', 'borderColor'];
    const PREVIEW_VARS = { primaryColor: '--p', accentColor: '--a', highlightColor: '--h', inkColor: '--i', mutedColor: '--m', surfaceColor: '--s', cardColor: '--c', borderColor: '--l' };

    const PRESETS = [
        { name: 'Charte du ministère', colors: ['#162233', '#fcd116', '#e8112d', '#102a2a', '#51605f', '#f8f7f2', '#ffffff', '#d9e2de'] },
        { name: 'Couleurs officielles du Bénin', colors: ['#008751', '#fcd116', '#e8112d', '#102a2a', '#51605f', '#f8f7f2', '#ffffff', '#d9e2de'] },
        { name: 'Bleu institutionnel', colors: ['#1d4ed8', '#f59e0b', '#dc2626', '#0f172a', '#475569', '#f8fafc', '#ffffff', '#e2e8f0'] },
        { name: 'Terre et or', colors: ['#9a3412', '#eab308', '#be123c', '#1c1917', '#57534e', '#faf7f2', '#fffdf8', '#e7e0d6'] },
        { name: 'Émeraude sobre', colors: ['#047857', '#d4a017', '#b91c1c', '#111827', '#4b5563', '#f3f4f6', '#ffffff', '#e5e7eb'] },
    ];

    /** "162233", "#162233", "#FFF" -> "#rrggbb"; null when the value is not a hex color. */
    function normalize(value) {
        let hex = String(value || '').trim().replace(/^#/, '');
        if (/^[0-9a-f]{3}$/i.test(hex)) {
            hex = hex.split('').map((c) => c + c).join('');
        }
        return /^[0-9a-f]{6}$/i.test(hex) ? '#' + hex.toLowerCase() : null;
    }

    function init() {
        const inputs = {};
        FIELDS.forEach((name) => {
            inputs[name] = document.querySelector(`input[name$="[${name}]"]`);
        });
        if (!inputs.primaryColor || document.getElementById('mcm-palette')) {
            return;
        }

        const panel = document.createElement('div');
        panel.id = 'mcm-palette';
        panel.className = 'mcm-palette';
        panel.innerHTML = `
            <div class="mcm-presets">
                <span class="mcm-label">Palettes prêtes à l'emploi</span>
                <div class="mcm-preset-list"></div>
            </div>
            <div class="mcm-label">Aperçu</div>
            <div class="mcm-preview" aria-hidden="true">
                <div class="mcm-topbar"><span>Espace presse</span><span>Agenda</span><span class="mcm-lang">FR</span></div>
                <div class="mcm-header">
                    <img src="/logo-mcm.png" alt="">
                    <nav><span class="is-active">Le ministère</span><span>Actualités</span><span>Documents</span></nav>
                </div>
                <div class="mcm-body">
                    <div>
                        <div class="mcm-title">La voix de <em>l'action publique.</em></div>
                        <p class="mcm-text">Garantir une information fiable et moderniser nos médias.</p>
                        <div class="mcm-buttons"><span class="mcm-btn">Dernières actualités</span><span class="mcm-btn-accent">S'abonner</span></div>
                    </div>
                    <div class="mcm-card">
                        <span class="mcm-category">Communiqué</span>
                        <strong>Lancement du fonds d'appui aux médias</strong>
                        <span class="mcm-date"><b>24</b> Oct</span>
                    </div>
                </div>
            </div>`;

        const preview = panel.querySelector('.mcm-preview');
        const swatches = {};

        function update() {
            FIELDS.forEach((name) => {
                const input = inputs[name];
                if (!input) {
                    return;
                }
                const hex = normalize(input.value);
                input.classList.toggle('is-invalid', input.value !== '' && !hex);
                if (hex) {
                    preview.style.setProperty(PREVIEW_VARS[name], hex);
                    swatches[name].value = hex;
                }
            });
        }

        // Text field (hex code) + clickable swatch, kept in sync in both directions.
        FIELDS.forEach((name) => {
            const input = inputs[name];
            if (!input) {
                return;
            }
            const wrapper = document.createElement('div');
            wrapper.className = 'mcm-hex-group';
            const swatch = document.createElement('input');
            swatch.type = 'color';
            swatch.className = 'mcm-hex-swatch';
            swatch.title = 'Choisir dans le nuancier';
            swatch.setAttribute('aria-label', 'Nuancier');
            swatch.value = normalize(input.value) || input.dataset.default || '#000000';
            input.parentNode.insertBefore(wrapper, input);
            wrapper.append(swatch, input);
            swatches[name] = swatch;

            swatch.addEventListener('input', () => {
                input.value = swatch.value;
                update();
            });
            input.addEventListener('input', update);
            input.addEventListener('blur', () => {
                const hex = normalize(input.value);
                if (hex) {
                    input.value = hex;
                }
                update();
            });
        });

        const list = panel.querySelector('.mcm-preset-list');
        PRESETS.forEach((preset) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'mcm-preset';
            button.title = preset.colors.join(' ');
            button.innerHTML = `<span class="mcm-swatches">${preset.colors.slice(0, 4).map((c) => `<i style="background:${c}"></i>`).join('')}</span><span>${preset.name}</span>`;
            button.addEventListener('click', () => {
                FIELDS.forEach((name, i) => {
                    if (inputs[name]) {
                        inputs[name].value = preset.colors[i];
                    }
                });
                update();
            });
            list.appendChild(button);
        });

        update();

        // Insert the panel at the top of the "Couleurs" tab.
        const tabPane = inputs.primaryColor.closest('.tab-pane') || inputs.primaryColor.closest('form');
        const firstRow = tabPane.querySelector('.form-column, .row, .form-fieldset') || tabPane.firstElementChild;
        firstRow.parentNode.insertBefore(panel, firstRow);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
    document.addEventListener('turbo:load', init);
})();
