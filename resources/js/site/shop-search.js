import { t } from './i18n';

/**
 * Zoekbalk in de header:
 * - de filter Nieuw/Gebruikt, een eigen single select die de keuze in een verborgen veld zet;
 * - live suggesties onder het veld vanaf twee letters (SearchSuggestionController), met pijltjes, Enter en Esc.
 */
const MIN_LENGTH = 2;
const DEBOUNCE_MS = 200;

const escapeHtml = (text) => String(text ?? '').replace(/[&<>"']/g, (char) => ({
    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
}[char]));

document.querySelectorAll('.mh-shopsearch').forEach((form) => {
    const toggle = form.querySelector('[data-shopsearch-toggle]');
    const list = form.querySelector('[data-shopsearch-options]');
    const label = form.querySelector('[data-shopsearch-label]');
    const value = form.querySelector('[data-shopsearch-value]');
    const input = form.querySelector('.mh-shopsearch__input');
    const panel = form.querySelector('[data-shopsearch-suggestions]');

    if (!toggle || !list || !label || !value || !input) {
        return;
    }

    /* ── Filter Nieuw/Gebruikt ── */

    const options = Array.from(list.querySelectorAll('[role="option"]'));

    const closeFilter = (focusToggle = false) => {
        list.hidden = true;
        toggle.setAttribute('aria-expanded', 'false');
        if (focusToggle) {
            toggle.focus();
        }
    };

    const openFilter = () => {
        closeSuggestions();
        list.hidden = false;
        toggle.setAttribute('aria-expanded', 'true');
        (options.find((option) => option.getAttribute('aria-selected') === 'true') || options[0])?.focus();
    };

    const choose = (option) => {
        options.forEach((item) => item.setAttribute('aria-selected', item === option ? 'true' : 'false'));
        value.value = option.dataset.value;
        label.textContent = option.textContent.trim();
        closeFilter();
        input.focus();
        // Met een andere filter horen er andere suggesties bij.
        lastRequest = '';
        requestSuggestions();
    };

    toggle.addEventListener('click', () => (list.hidden ? openFilter() : closeFilter()));

    toggle.addEventListener('keydown', (event) => {
        if (event.key === 'ArrowDown' && list.hidden) {
            event.preventDefault();
            openFilter();
        }
    });

    options.forEach((option, index) => {
        option.addEventListener('click', () => choose(option));
        option.addEventListener('keydown', (event) => {
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                choose(option);
            } else if (event.key === 'ArrowDown') {
                event.preventDefault();
                options[(index + 1) % options.length].focus();
            } else if (event.key === 'ArrowUp') {
                event.preventDefault();
                options[(index - 1 + options.length) % options.length].focus();
            } else if (event.key === 'Escape') {
                closeFilter(true);
            }
        });
    });

    /* ── Live suggesties ── */

    const suggestUrl = form.dataset.suggestUrl;
    let debounceTimer = null;
    let controller = null;
    let lastRequest = '';
    let activeIndex = -1;

    const links = () => (panel ? Array.from(panel.querySelectorAll('[data-suggestion]')) : []);

    function closeSuggestions() {
        if (!panel) {
            return;
        }
        panel.hidden = true;
        input.setAttribute('aria-expanded', 'false');
        input.removeAttribute('aria-activedescendant');
        activeIndex = -1;
    }

    const setActive = (index) => {
        const items = links();
        activeIndex = items.length === 0 ? -1 : (index + items.length) % items.length;
        items.forEach((item, i) => item.classList.toggle('is-active', i === activeIndex));
        if (activeIndex >= 0) {
            input.setAttribute('aria-activedescendant', items[activeIndex].id);
            items[activeIndex].scrollIntoView({ block: 'nearest' });
        } else {
            input.removeAttribute('aria-activedescendant');
        }
    };

    // Geconfigureerde units tekenen we zoals hun 3D-weergave op /modulaire-units/; Three.js laadt pas bij de eerste.
    const thumbnails = new Map();
    let viewerModule = null;

    const drawThumbnails = (data) => {
        data.units.forEach((unit, index) => {
            if (!unit.viewer) {
                return;
            }

            const key = JSON.stringify(unit.viewer);
            if (!thumbnails.has(key)) {
                viewerModule ??= import('../unit-viewer');
                thumbnails.set(key, viewerModule.then(({ renderUnitThumbnail }) => renderUnitThumbnail(unit.viewer.configuration, unit.viewer.dimensions, data.backdrops)));
            }

            thumbnails.get(key)
                .catch(() => unit.image)
                .then((src) => {
                    const thumb = panel.querySelector(`[data-suggestion-thumb="${index}"]`);
                    // Alleen invullen als dit nog dezelfde suggestie is.
                    if (src && thumb && thumb.closest('a')?.getAttribute('href') === unit.url && !thumb.firstChild) {
                        const img = document.createElement('img');
                        img.src = src;
                        img.alt = '';
                        thumb.appendChild(img);
                    }
                });
        });
    };

    const render = (data, term) => {
        if (data.units.length === 0) {
            const composerUrl = form.dataset.unitComposerUrl;
            panel.innerHTML = `
                <p class="mh-shopsearch__empty">${escapeHtml(t('Geen units gevonden voor “:query”.', { query: term }))}</p>
                ${composerUrl ? `<a class="mh-shopsearch__all" id="mh-suggestion-composer" href="${escapeHtml(composerUrl)}" role="option" data-suggestion>${escapeHtml(t('Stel zelf een unit samen'))} <span aria-hidden="true">→</span></a>` : ''}`;
        } else {
            const items = data.units.map((unit, index) => `
                <a class="mh-shopsearch__suggestion" id="mh-suggestion-${index}" href="${escapeHtml(unit.url)}" role="option" data-suggestion>
                    <span class="mh-shopsearch__thumb" data-suggestion-thumb="${index}">${unit.image && !unit.viewer ? `<img src="${escapeHtml(unit.image)}" alt="" loading="lazy">` : ''}</span>
                    <span class="mh-shopsearch__text">
                        <span class="mh-shopsearch__title">${escapeHtml(unit.title)}</span>
                        <span class="mh-shopsearch__meta">${[unit.type, unit.price].filter(Boolean).map(escapeHtml).join(' · ')}</span>
                    </span>
                </a>`).join('');

            panel.innerHTML = `${items}
                <a class="mh-shopsearch__all" id="mh-suggestion-all" href="${escapeHtml(data.url)}" role="option" data-suggestion>${escapeHtml(t('Bekijk alle resultaten (:count)', { count: data.total }))} <span aria-hidden="true">→</span></a>`;
        }

        panel.hidden = false;
        input.setAttribute('aria-expanded', 'true');
        activeIndex = -1;
        drawThumbnails(data);
    };

    function requestSuggestions() {
        if (!panel || !suggestUrl) {
            return;
        }

        const term = input.value.trim();
        const key = `${value.value}|${term}`;

        if (term.length < MIN_LENGTH) {
            controller?.abort();
            lastRequest = '';
            closeSuggestions();
            return;
        }

        if (key === lastRequest) {
            // Zelfde zoekopdracht: de vorige suggesties weer tonen.
            if (panel.innerHTML.trim() !== '') {
                panel.hidden = false;
                input.setAttribute('aria-expanded', 'true');
            }
            return;
        }

        lastRequest = key;
        controller?.abort();
        controller = new AbortController();

        const url = new URL(suggestUrl, window.location.origin);
        url.searchParams.set('s', term);
        url.searchParams.set('type', value.value);

        fetch(url, { headers: { Accept: 'application/json' }, signal: controller.signal })
            .then((response) => (response.ok ? response.json() : Promise.reject(response)))
            .then((data) => {
                // Alleen tonen als het veld intussen niet is veranderd.
                if (`${value.value}|${input.value.trim()}` === key) {
                    render(data, term);
                }
            })
            .catch((error) => {
                if (error?.name !== 'AbortError') {
                    closeSuggestions();
                }
            });
    }

    input.addEventListener('input', () => {
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(requestSuggestions, DEBOUNCE_MS);
    });

    input.addEventListener('focus', requestSuggestions);

    input.addEventListener('keydown', (event) => {
        if (!panel || panel.hidden) {
            return;
        }

        if (event.key === 'ArrowDown') {
            event.preventDefault();
            setActive(activeIndex + 1);
        } else if (event.key === 'ArrowUp') {
            event.preventDefault();
            setActive(activeIndex - 1);
        } else if (event.key === 'Enter' && activeIndex >= 0) {
            event.preventDefault();
            window.location.href = links()[activeIndex].href;
        } else if (event.key === 'Escape') {
            closeSuggestions();
        }
    });

    document.addEventListener('click', (event) => {
        if (!list.hidden && !form.querySelector('.mh-shopsearch__filter').contains(event.target)) {
            closeFilter();
        }
        if (panel && !panel.hidden && !form.contains(event.target)) {
            closeSuggestions();
        }
    });
});
