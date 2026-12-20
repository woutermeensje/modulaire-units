/**
 * Filter Nieuw/Gebruikt in de zoekbalk van de topbalk: een eigen single select
 * die de gekozen waarde in een verborgen veld zet.
 */
document.querySelectorAll('.mh-shopsearch').forEach((form) => {
    const toggle = form.querySelector('[data-shopsearch-toggle]');
    const list = form.querySelector('[data-shopsearch-options]');
    const label = form.querySelector('[data-shopsearch-label]');
    const value = form.querySelector('[data-shopsearch-value]');

    if (!toggle || !list || !label || !value) {
        return;
    }

    const options = Array.from(list.querySelectorAll('[role="option"]'));

    const close = (focusToggle = false) => {
        list.hidden = true;
        toggle.setAttribute('aria-expanded', 'false');
        if (focusToggle) {
            toggle.focus();
        }
    };

    const open = () => {
        list.hidden = false;
        toggle.setAttribute('aria-expanded', 'true');
        (options.find((option) => option.getAttribute('aria-selected') === 'true') || options[0])?.focus();
    };

    const choose = (option) => {
        options.forEach((item) => item.setAttribute('aria-selected', item === option ? 'true' : 'false'));
        value.value = option.dataset.value;
        label.textContent = option.textContent.trim();
        close();
        form.querySelector('.mh-shopsearch__input')?.focus();
    };

    toggle.addEventListener('click', () => (list.hidden ? open() : close()));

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
                close(true);
            }
        });
    });

    toggle.addEventListener('keydown', (event) => {
        if (event.key === 'ArrowDown' && list.hidden) {
            event.preventDefault();
            open();
        }
    });

    document.addEventListener('click', (event) => {
        if (!list.hidden && !form.querySelector('.mh-shopsearch__filter').contains(event.target)) {
            close();
        }
    });
});
